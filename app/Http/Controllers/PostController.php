<?php

namespace App\Http\Controllers;

use App\Models\Comment;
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

        $repost = Post::create([
            'author_id' => MongoIds::parse((string) $user->_id),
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
            'repost_of' => MongoIds::parse((string) $original->_id),
            'original_author' => $original->author,
            'counters' => [
                'likes' => 0,
                'comments' => 0,
                'shares' => 0,
            ],
        ]);

        User::where('_id', MongoIds::parse((string) $user->_id))->increment('stats.posts_count');

        return response()->json([
            'message' => 'Postingan berhasil diulang.',
            'post' => ApiResources::post($repost),
        ], 201);
    }

    public function like(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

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

        return response()->json(['message' => 'Post disukai.']);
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
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $comments->map(fn (Comment $comment) => ApiResources::comment($comment))->all(),
        ]);
    }

    public function addComment(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:280'],
        ]);

        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $post = Post::find(MongoIds::parse($id));

        abort_if(! $post, 404, 'Post tidak ditemukan.');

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
        ]);

        $embeddedComment = [
            '_id' => $comment->_id,
            'author' => $comment->author,
            'text' => $comment->text,
            'created_at' => new UTCDateTime($comment->created_at),
        ];

        DB::connection('mongodb')->getMongoDB()->selectCollection('posts')->updateOne(
            ['_id' => MongoIds::parse((string) $post->_id)],
            [
                '$push' => [
                    'latest_comments' => [
                        '$each' => [$embeddedComment],
                        '$slice' => -3,
                    ],
                ],
                '$inc' => ['counters.comments' => 1],
            ]
        );

        if (! MongoIds::equals($post->author_id, $userId)) {
            $this->notify($post, $user, 'comment');
        }

        return response()->json([
            'message' => 'Komentar ditambahkan.',
            'comment' => ApiResources::comment($comment),
        ], 201);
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
