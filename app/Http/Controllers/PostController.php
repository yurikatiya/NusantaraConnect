<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentLike;
use App\Models\Like;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use App\Support\ApiResources;
use App\Support\MongoIds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\BulkWriteException;

class PostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cursor' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Post::query();

        if (! empty($data['cursor'])) {
            $query->where('_id', '<', MongoIds::parse($data['cursor']));
        }

        $limit = (int) ($data['limit'] ?? 20);
        $posts = $query->orderByDesc('created_at')->orderByDesc('_id')->limit($limit)->get();

        return response()->json([
            'data' => $posts->map(fn (Post $post) => ApiResources::post($post))->all(),
            'next_cursor' => $posts->count() === $limit
                ? (string) $posts->last()->_id
                : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:280', 'required_without:media'],
            'media' => ['nullable', 'array', 'max:4', 'required_without:text'],
            'media.*' => ['url', 'max:2048'],
            'hashtags' => ['nullable', 'array', 'max:10'],
            'hashtags.*' => ['string', 'regex:/^[A-Za-z0-9_]{1,30}$/'],
            'location' => ['nullable', 'array'],
            'location.latitude' => ['required_with:location', 'numeric', 'between:-90,90'],
            'location.longitude' => ['required_with:location', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $text = trim($data['text'] ?? '');
        $hashtags = $this->hashtags($text, $data['hashtags'] ?? []);

        $post = Post::create([
            'author_id' => $userId,
            'author' => [
                'id' => (string) $user->_id,
                'username' => $user->username,
                'display_name' => $user->display_name,
                'avatar_url' => $user->avatar_url,
            ],
            'text' => $text,
            'media' => $data['media'] ?? [],
            'hashtags' => $hashtags,
            'location' => isset($data['location'])
                ? [
                    'type' => 'Point',
                    'coordinates' => [
                        (float) $data['location']['longitude'],
                        (float) $data['location']['latitude'],
                    ],
                ]
                : null,
            'latest_comments' => [],
            'counters' => [
                'likes' => 0,
                'comments' => 0,
                'shares' => 0,
            ],
        ]);

        User::where('_id', $user->_id)->increment('stats.posts_count');

        return response()->json([
            'message' => 'Post berhasil dibuat.',
            'post' => ApiResources::post($post),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        return response()->json(['post' => ApiResources::post($post)]);
    }

    public function hashtag(Request $request, string $tag): JsonResponse
    {
        $data = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $tag = strtolower(trim($tag));
        $limit = (int) ($data['limit'] ?? 20);
        $posts = Post::where('hashtags', $tag)
            ->orderByDesc('created_at')
            ->orderByDesc('_id')
            ->limit($limit)
            ->get();

        return response()->json([
            'hashtag' => $tag,
            'data' => $posts->map(fn (Post $post) => ApiResources::post($post))->all(),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');
        abort_unless(MongoIds::equals($post->author_id, $userId), 403, 'Anda tidak boleh menghapus post ini.');

        $post->delete();
        Like::where('post_id', MongoIds::parse((string) $post->_id))->delete();
        Comment::where('post_id', MongoIds::parse((string) $post->_id))->delete();
        User::where('_id', $user->_id)->decrement('stats.posts_count');

        return response()->json(['message' => 'Post berhasil dihapus.']);
    }

    public function repost(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $original = Post::find(MongoIds::parse($id));

        abort_if(! $original, 404, 'Post tidak ditemukan.');

        $userId = MongoIds::parse((string) $user->_id);
        $originalId = MongoIds::parse((string) $original->_id);
        $existingRepost = Post::where('author_id', $userId)
            ->where('repost_of', $originalId)
            ->first();

        if ($existingRepost) {
            $existingRepost->delete();
            User::where('_id', $userId)->decrement('stats.posts_count');

            return response()->json([
                'message' => 'Postingan ulang dibatalkan.',
                'reposted' => false,
            ]);
        }

        $repost = Post::create([
            'author_id' => $userId,
            'author' => [
                'id' => (string) $user->_id,
                'username' => $user->username,
                'display_name' => $user->display_name,
                'avatar_url' => $user->avatar_url,
            ],
            'text' => $original->text,
            'media' => $original->media ?? [],
            'hashtags' => $original->hashtags ?? [],
            'location' => $original->location,
            'latest_comments' => [],
            'repost_of' => $originalId,
            'original_author' => $original->author,
            'counters' => [
                'likes' => 0,
                'comments' => 0,
                'shares' => 0,
            ],
        ]);

        User::where('_id', $userId)->increment('stats.posts_count');

        return response()->json([
            'message' => 'Postingan berhasil diulang.',
            'post' => ApiResources::post($repost),
            'reposted' => true,
        ], 201);
    }

    public function like(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        $existingLike = Like::where('post_id', MongoIds::parse((string) $post->_id))
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
            Post::where('_id', $post->_id)->decrement('counters.likes');

            return response()->json([
                'message' => 'Like dihapus.',
                'liked' => false,
            ]);
        }

        try {
            Like::create([
                'post_id' => MongoIds::parse((string) $post->_id),
                'user_id' => $userId,
            ]);
        } catch (BulkWriteException) {
            return response()->json(['message' => 'Post sudah disukai.'], 409);
        }

        Post::where('_id', $post->_id)->increment('counters.likes');

        if (! MongoIds::equals($post->author_id, $userId)) {
            $this->notify($post, $user, 'like');
        }

        return response()->json([
            'message' => 'Post disukai.',
            'liked' => true,
        ]);
    }

    public function unlike(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        $deleted = Like::where('post_id', $post->_id)
            ->where('user_id', $userId)
            ->delete();

        if ($deleted > 0) {
            Post::where('_id', $post->_id)->decrement('counters.likes');
        }

        return response()->json(['message' => 'Like dihapus.']);
    }

    public function comments(string $id): JsonResponse
    {
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        $comments = Comment::where('post_id', MongoIds::parse((string) $post->_id))
            ->whereNull('parent_comment_id')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $comments->map(function (Comment $comment): array {
                $resource = ApiResources::comment($comment);
                $resource['replies'] = Comment::where(
                    'parent_comment_id',
                    MongoIds::parse((string) $comment->_id)
                )
                    ->orderBy('created_at')
                    ->limit(20)
                    ->get()
                    ->map(fn (Comment $reply) => ApiResources::comment($reply))
                    ->all();

                return $resource;
            })->all(),
        ]);
    }

    public function addComment(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:280'],
            'parent_comment_id' => ['nullable', 'string'],
        ]);

        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        $parentCommentId = null;
        if (! empty($data['parent_comment_id'])) {
            $parentCommentId = MongoIds::parse($data['parent_comment_id']);
            $parentComment = Comment::where('_id', $parentCommentId)
                ->where('post_id', MongoIds::parse((string) $post->_id))
                ->first();

            abort_if(! $parentComment, 404, 'Komentar induk tidak ditemukan.');
        }

        $comment = Comment::create([
            'post_id' => MongoIds::parse((string) $post->_id),
            'author_id' => $userId,
            'author' => [
                'id' => (string) $user->_id,
                'username' => $user->username,
                'display_name' => $user->display_name,
                'avatar_url' => $user->avatar_url,
            ],
            'text' => trim($data['text']),
            'parent_comment_id' => $parentCommentId,
            'counters' => [
                'likes' => 0,
            ],
        ]);

        $embeddedComment = [
            '_id' => $comment->_id,
            'author' => $comment->author,
            'text' => $comment->text,
            'created_at' => new UTCDateTime($comment->created_at),
        ];

        $postUpdate = ['$inc' => ['counters.comments' => 1]];
        if (! $parentCommentId) {
            $postUpdate['$push'] = [
                'latest_comments' => [
                    '$each' => [$embeddedComment],
                    '$slice' => -3,
                ],
            ];
        }

        DB::connection('mongodb')->getMongoDB()->selectCollection('posts')->updateOne(
            ['_id' => MongoIds::parse((string) $post->_id)],
            $postUpdate
        );

        if (! MongoIds::equals($post->author_id, $userId)) {
            $this->notify($post, $user, 'comment');
        }

        return response()->json([
            'message' => 'Komentar ditambahkan.',
            'comment' => ApiResources::comment($comment),
        ], 201);
    }

    public function likeComment(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $commentId = MongoIds::parse($id);
        $comment = Comment::find($commentId);

        abort_if(! $comment, 404, 'Komentar tidak ditemukan.');

        $existingLike = CommentLike::where('comment_id', $commentId)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
            Comment::where('_id', $commentId)->decrement('counters.likes');

            return response()->json([
                'message' => 'Like komentar dihapus.',
                'liked' => false,
            ]);
        }

        try {
            CommentLike::create([
                'comment_id' => $commentId,
                'user_id' => $userId,
            ]);
        } catch (BulkWriteException) {
            return response()->json(['message' => 'Komentar sudah disukai.'], 409);
        }

        Comment::where('_id', $commentId)->increment('counters.likes');

        return response()->json([
            'message' => 'Komentar disukai.',
            'liked' => true,
        ]);
    }

    public function share(Request $request, string $id): JsonResponse
    {
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

        Post::where('_id', $post->_id)->increment('counters.shares');

        return response()->json([
            'message' => 'Post dibagikan.',
            'url' => url('/?post='.$id),
        ]);
    }

    private function hashtags(string $text, array $provided): array
    {
        preg_match_all('/(?:^|\s)#([A-Za-z0-9_]{1,30})/u', $text, $matches);

        $hashtags = array_merge($provided, $matches[1] ?? []);

        return collect($hashtags)
            ->map(fn (string $tag) => strtolower(ltrim($tag, '#')))
            ->unique()
            ->take(10)
            ->values()
            ->all();
    }

    private function notify(Post $post, User $actor, string $type): void
    {
        Notification::create([
            'recipient_id' => MongoIds::parse((string) $post->author_id),
            'actor' => [
                'id' => (string) $actor->_id,
                'username' => $actor->username,
                'display_name' => $actor->display_name,
                'avatar_url' => $actor->avatar_url,
            ],
            'type' => $type,
            'target_type' => 'post',
            'target_id' => MongoIds::parse((string) $post->_id),
            'read_at' => null,
        ]);
    }
}
