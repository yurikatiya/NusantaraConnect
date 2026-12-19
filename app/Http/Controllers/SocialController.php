<?php

namespace App\Http\Controllers;

use App\Models\Follow;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use App\Support\ApiResources;
use App\Support\MongoIds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MongoDB\Driver\Exception\BulkWriteException;

class SocialController extends Controller
{
    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cursor' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $user = $request->attributes->get('auth_user');
        $following = Follow::where('follower_id', $user->_id)->pluck('following_id')->all();
        $following[] = $user->_id;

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

        $posts = Post::where('author_id', $profile->_id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'user' => ApiResources::user($profile),
            'posts' => $posts->map(fn (Post $post) => ApiResources::post($post))->all(),
        ]);
    }

    public function follow(Request $request, string $username): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $target = User::where('username', strtolower($username))->first();

        abort_if(! $target, 404, 'User tidak ditemukan.');
        abort_if(MongoIds::equals($target->_id, $user->_id), 422, 'Anda tidak dapat mengikuti diri sendiri.');

        try {
            Follow::create([
                'follower_id' => $user->_id,
                'following_id' => $target->_id,
            ]);
        } catch (BulkWriteException) {
            return response()->json(['message' => 'User sudah diikuti.'], 409);
        }

        User::where('_id', $user->_id)->increment('stats.following_count');
        User::where('_id', $target->_id)->increment('stats.followers_count');

        Notification::create([
            'recipient_id' => $target->_id,
            'actor' => [
                'id' => (string) $user->_id,
                'username' => $user->username,
                'display_name' => $user->display_name,
                'avatar_url' => $user->avatar_url,
            ],
            'type' => 'follow',
            'target_type' => 'user',
            'target_id' => $user->_id,
            'read_at' => null,
        ]);

        return response()->json(['message' => 'User berhasil diikuti.']);
    }

    public function unfollow(Request $request, string $username): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $target = User::where('username', strtolower($username))->first();

        abort_if(! $target, 404, 'User tidak ditemukan.');

        $deleted = Follow::where('follower_id', $user->_id)
            ->where('following_id', $target->_id)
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

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $notifications = Notification::where('recipient_id', $user->_id)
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
            ->where('recipient_id', $user->_id)
            ->first();

        abort_if(! $notification, 404, 'Notifikasi tidak ditemukan.');

        $notification->read_at = now();
        $notification->save();

        return response()->json(['message' => 'Notifikasi ditandai dibaca.']);
    }
}
