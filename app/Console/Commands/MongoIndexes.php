<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MongoIndexes extends Command
{
    protected $signature = 'mongo:indexes';

    protected $description = 'Create MongoDB indexes for NusantaraConnect';

    public function handle(): int
    {
        $database = DB::connection('mongodb')->getMongoDB();

        $database->selectCollection('users')->createIndex(
            ['username' => 1],
            ['unique' => true, 'name' => 'username_unique']
        );
        $database->selectCollection('users')->createIndex(
            ['email' => 1],
            ['unique' => true, 'name' => 'email_unique']
        );
        $database->selectCollection('users')->createIndex(
            ['auth_token_hash' => 1],
            ['name' => 'auth_token_hash']
        );
        $database->selectCollection('users')->createIndex(
            ['username' => 'text', 'display_name' => 'text'],
            ['name' => 'user_text_search']
        );

        $database->selectCollection('posts')->createIndex(
            ['author_id' => 1, 'created_at' => -1],
            ['name' => 'author_timeline']
        );
        $database->selectCollection('posts')->createIndex(
            ['hashtags' => 1, 'created_at' => -1],
            ['name' => 'hashtag_timeline']
        );
        $database->selectCollection('posts')->createIndex(
            ['created_at' => -1, '_id' => -1],
            ['name' => 'global_timeline']
        );
        $database->selectCollection('posts')->createIndex(
            ['location' => '2dsphere'],
            ['name' => 'post_location']
        );

        $database->selectCollection('follows')->createIndex(
            ['follower_id' => 1, 'following_id' => 1],
            ['unique' => true, 'name' => 'follow_unique']
        );
        $database->selectCollection('posts')->createIndex(
            ['author_id' => 1, 'repost_of' => 1],
            ['unique' => true, 'name' => 'repost_unique', 'partialFilterExpression' => ['repost_of' => ['$exists' => true]]]
        );
        $database->selectCollection('follows')->createIndex(
            ['following_id' => 1, 'created_at' => -1],
            ['name' => 'followers_timeline']
        );

        $database->selectCollection('likes')->createIndex(
            ['post_id' => 1, 'user_id' => 1],
            ['unique' => true, 'name' => 'like_unique']
        );
        $database->selectCollection('likes')->createIndex(
            ['user_id' => 1, 'created_at' => -1],
            ['name' => 'user_likes']
        );

        $database->selectCollection('comments')->createIndex(
            ['post_id' => 1, 'created_at' => -1],
            ['name' => 'post_comments']
        );
        $database->selectCollection('comments')->createIndex(
            ['parent_comment_id' => 1, 'created_at' => -1],
            ['name' => 'comment_replies']
        );

        $database->selectCollection('comment_likes')->createIndex(
            ['comment_id' => 1, 'user_id' => 1],
            ['unique' => true, 'name' => 'comment_like_unique']
        );

        $database->selectCollection('notifications')->createIndex(
            ['recipient_id' => 1, 'created_at' => -1],
            ['name' => 'recipient_notifications']
        );
        $database->selectCollection('notifications')->createIndex(
            ['expire_at' => 1],
            [
                'expireAfterSeconds' => 0,
                'name' => 'notification_ttl_30_days',
            ]
        );

        $this->components->info('MongoDB indexes berhasil dibuat.');

        return self::SUCCESS;
    }
}
