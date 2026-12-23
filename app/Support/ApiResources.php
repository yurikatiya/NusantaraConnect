<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use MongoDB\BSON\UTCDateTime;

final class ApiResources
{
    public static function user(User $user, bool $includePrivate = false): array
    {
        $resource = [
            'id' => (string) $user->_id,
            'username' => $user->username,
            'display_name' => $user->display_name,
            'bio' => $user->bio,
            'avatar_url' => $user->avatar_url,
            'stats' => $user->stats ?? [
                'posts_count' => 0,
                'followers_count' => 0,
                'following_count' => 0,
            ],
            'created_at' => self::iso($user->created_at),
        ];

        if ($includePrivate) {
            $resource['email'] = $user->email;
        }

        return $resource;
    }

    public static function post(Post $post): array
    {
        return [
            'id' => (string) $post->_id,
            'author' => $post->author,
            'text' => $post->text,
            'media' => $post->media ?? [],
            'hashtags' => $post->hashtags ?? [],
            'location' => $post->location ?? null,
            'latest_comments' => collect($post->latest_comments ?? [])
                ->map(fn (array $comment) => self::embeddedComment($comment))
                ->all(),
            'repost_of' => $post->repost_of ? (string) $post->repost_of : null,
            'original_author' => $post->original_author ?? null,
            'counters' => $post->counters ?? [
                'likes' => 0,
                'comments' => 0,
                'shares' => 0,
            ],
            'created_at' => self::iso($post->created_at),
            'updated_at' => self::iso($post->updated_at),
        ];
    }

    public static function comment(Comment $comment): array
    {
        return [
            'id' => (string) $comment->_id,
            'post_id' => (string) $comment->post_id,
            'author' => $comment->author,
            'text' => $comment->text,
            'parent_comment_id' => $comment->parent_comment_id
                ? (string) $comment->parent_comment_id
                : null,
            'counters' => $comment->counters ?? [
                'likes' => 0,
            ],
            'created_at' => self::iso($comment->created_at),
        ];
    }

    public static function notification(Notification $notification): array
    {
        return [
            'id' => (string) $notification->_id,
            'type' => $notification->type,
            'actor' => $notification->actor,
            'target' => [
                'type' => $notification->target_type,
                'id' => (string) $notification->target_id,
            ],
            'read_at' => self::iso($notification->read_at),
            'created_at' => self::iso($notification->created_at),
        ];
    }

    private static function iso(mixed $value): ?string
    {
        if ($value instanceof UTCDateTime) {
            return $value->toDateTime()->format(DATE_ATOM);
        }

        return $value?->toIso8601String();
    }

    private static function embeddedComment(array $comment): array
    {
        return [
            'id' => (string) ($comment['_id'] ?? ''),
            'author' => $comment['author'] ?? [],
            'text' => $comment['text'] ?? '',
            'created_at' => self::iso($comment['created_at'] ?? null),
        ];
    }
}
