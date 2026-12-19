<?php

namespace App\Http\Controllers;

use App\Models\Follow;
use App\Models\Comment;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use App\Support\ApiResources;
use App\Support\MongoIds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\ReadConcern;
use MongoDB\Driver\Exception\BulkWriteException;
use MongoDB\Driver\WriteConcern;
use Throwable;

class SocialController extends Controller
{
    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cursor' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $user = $request->attributes->get('auth_user');
        $userId = MongoIds::parse((string) $user->_id);
        $following = Follow::where('follower_id', $userId)->pluck('following_id')->all();
        $following[] = $userId;

        $query = Post::whereIn('author_id', $following);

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

    public function profile(string $username): JsonResponse
    {
        $profile = User::where('username', strtolower($username))->first();

        abort_if(! $profile, 404, 'User tidak ditemukan.');

        $posts = Post::where('author_id', MongoIds::parse((string) $profile->_id))
            ->whereNull('repost_of')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
        $reposts = Post::where('author_id', MongoIds::parse((string) $profile->_id))
            ->whereNotNull('repost_of')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
        $comments = Comment::where('author_id', MongoIds::parse((string) $profile->_id))
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $replies = $comments->map(function (Comment $comment): array {
            $post = Post::find(MongoIds::parse((string) $comment->post_id));

            return [
                'comment' => ApiResources::comment($comment),
                'post' => $post ? ApiResources::post($post) : null,
            ];
        })->filter(fn (array $reply): bool => $reply['post'] !== null)->values();

        return response()->json([
            'user' => ApiResources::user($profile),
            'posts' => $posts->map(fn (Post $post) => ApiResources::post($post))->all(),
            'replies' => $replies->all(),
            'reposts' => $reposts->map(fn (Post $post) => ApiResources::post($post))->all(),
        ]);
    }

    public function follow(Request $request, string $username): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $target = User::where('username', strtolower($username))->first();

        abort_if(! $target, 404, 'User tidak ditemukan.');
        abort_if(MongoIds::equals($target->_id, $user->_id), 422, 'Anda tidak dapat mengikuti diri sendiri.');

        $client = DB::connection('mongodb')->getClient();
        $database = DB::connection('mongodb')->getDatabase();
        $session = $client->startSession();
        $followerId = MongoIds::parse((string) $user->_id);
        $followingId = MongoIds::parse((string) $target->_id);

        try {
            $session->startTransaction([
                'readConcern' => new ReadConcern(ReadConcern::SNAPSHOT),
                'writeConcern' => new WriteConcern(WriteConcern::MAJORITY),
            ]);

            $follows = $database->selectCollection('follows');
            $users = $database->selectCollection('users');
            $notifications = $database->selectCollection('notifications');

            $existing = $follows->findOne([
                'follower_id' => $followerId,
                'following_id' => $followingId,
            ], ['session' => $session]);

            if ($existing) {
                throw new \RuntimeException('already-following');
            }

            $now = new UTCDateTime(now());
            $follows->insertOne([
                'follower_id' => $followerId,
                'following_id' => $followingId,
                'created_at' => $now,
                'updated_at' => $now,
            ], ['session' => $session]);

            $users->updateOne(
                ['_id' => $followerId],
                ['$inc' => ['stats.following_count' => 1]],
                ['session' => $session]
            );
            $users->updateOne(
                ['_id' => $followingId],
                ['$inc' => ['stats.followers_count' => 1]],
                ['session' => $session]
            );

            $notifications->insertOne([
                'recipient_id' => $followingId,
                'actor' => [
                    'id' => (string) $user->_id,
                    'username' => $user->username,
                    'display_name' => $user->display_name,
                    'avatar_url' => $user->avatar_url,
                ],
                'type' => 'follow',
                'target_type' => 'user',
                'target_id' => $followerId,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'expire_at' => new UTCDateTime(now()->addDays(30)),
            ], ['session' => $session]);

            $session->commitTransaction();
        } catch (Throwable $error) {
            if ($session->isInTransaction()) {
                $session->abortTransaction();
            }

            if ($error instanceof BulkWriteException || $error->getMessage() === 'already-following') {
                return response()->json(['message' => 'User sudah diikuti.'], 409);
            }

            report($error);

            return response()->json(['message' => 'Follow gagal. Semua perubahan dibatalkan.'], 500);
        } finally {
            $session->endSession();
        }

        return response()->json(['message' => 'User berhasil diikuti.']);
    }

    public function unfollow(Request $request, string $username): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $target = User::where('username', strtolower($username))->first();

        abort_if(! $target, 404, 'User tidak ditemukan.');

        $deleted = Follow::where('follower_id', MongoIds::parse((string) $user->_id))
            ->where('following_id', MongoIds::parse((string) $target->_id))
            ->delete();

        if ($deleted > 0) {
            User::where('_id', $user->_id)->decrement('stats.following_count');
            User::where('_id', $target->_id)->decrement('stats.followers_count');
        }

        return response()->json(['message' => 'User berhasil dibatalkan mengikuti.']);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $query = trim($data['q']);
        $users = User::where('username', 'like', $query.'%')
            ->orWhere('display_name', 'like', '%'.$query.'%')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $users->map(fn (User $user) => ApiResources::user($user))->all(),
        ]);
    }

    public function realtimeSearch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $query = trim($data['q']);
        $users = User::where('username', 'like', $query.'%')
            ->orWhere('display_name', 'like', '%'.$query.'%')
            ->limit(8)
            ->get();
        $posts = Post::where('text', 'like', '%'.$query.'%')
            ->orWhere('hashtags', 'like', '%'.$query.'%')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'query' => $query,
            'users' => $users->map(fn (User $user) => ApiResources::user($user))->all(),
            'posts' => $posts->map(fn (Post $post) => ApiResources::post($post))->all(),
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $notifications = Notification::where('recipient_id', MongoIds::parse((string) $user->_id))
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return response()->json([
            'data' => $notifications
                ->map(fn (Notification $notification) => ApiResources::notification($notification))
                ->all(),
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $notification = Notification::where('_id', MongoIds::parse($id))
            ->where('recipient_id', MongoIds::parse((string) $user->_id))
            ->first();

        abort_if(! $notification, 404, 'Notifikasi tidak ditemukan.');

        $notification->read_at = now();
        $notification->save();

        return response()->json(['message' => 'Notifikasi ditandai dibaca.']);
    }
}
