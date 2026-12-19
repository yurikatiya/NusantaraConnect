<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MongoPurgeSpam extends Command
{
    protected $signature = 'mongo:purge-spam';

    protected $description = 'Delete posts containing #spam or #judol and their comments';

    public function handle(): int
    {
        $database = DB::connection('mongodb')->getDatabase();
        $posts = $database->selectCollection('posts');
        $comments = $database->selectCollection('comments');

        $filter = [
            '$or' => [
                ['hashtags' => ['$in' => ['spam', 'judol']]],
                ['text' => ['$regex' => '#(spam|judol)(?:\\s|$)', '$options' => 'i']],
            ],
        ];

        $postIds = iterator_to_array(
            $posts->find($filter, ['projection' => ['_id' => 1]])
        );

        $postIds = array_map(
            fn (mixed $post): mixed => $post['_id'],
            $postIds
        );

        $deletedComments = 0;
        $deletedPosts = 0;

        if ($postIds !== []) {
            $deletedComments = $comments->deleteMany([
                'post_id' => ['$in' => $postIds],
           ])->getDeletedCount();

            $deletedPosts = $posts->deleteMany([
                '_id' => ['$in' => $postIds],
           ])->getDeletedCount();
        }

        $this->components->info(
            "Dihapus {$deletedPosts} post dan {$deletedComments} komentar spam/judol."
        );

        return self::SUCCESS;
    }
}
