<?php

namespace App\Http\Controllers;

use App\Models\Follow;
use App\Support\MongoIds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;

class AggregationController extends Controller
{
    public function trending(): JsonResponse
    {
        $pipeline = [
            ['$match' => ['created_at' => ['$gte' => new UTCDateTime(now()->subHours(24))]]],
            ['$unwind' => '$hashtags'],
            ['$group' => [
                '_id' => '$hashtags',
                'post_count' => ['$sum' => 1],
            ]],
            ['$sort' => ['post_count' => -1, '_id' => 1]],
            ['$limit' => 5],
            ['$project' => [
                '_id' => 0,
                'hashtag' => '$_id',
                'post_count' => 1,
            ]],
        ];

        return response()->json([
            'data' => iterator_to_array($this->posts()->aggregate($pipeline)),
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
        ]);

        $user = DB::connection('mongodb')->getDatabase()
            ->selectCollection('users')
            ->findOne(['username' => strtolower($data['username'])]);

        abort_if(! $user, 404, 'User tidak ditemukan.');

        $pipeline = [
            ['$match' => ['follower_id' => $user['_id']]],
            ['$lookup' => [
                'from' => 'posts',
                'localField' => 'following_id',
                'foreignField' => 'author_id',
                'as' => 'posts',
            ]],
            ['$unwind' => '$posts'],
            ['$replaceRoot' => ['newRoot' => '$posts']],
            ['$sort' => ['created_at' => -1, '_id' => -1]],
            ['$limit' => 10],
            ['$project' => [
                '_id' => ['$toString' => '$_id'],
                'author' => 1,
                'text' => 1,
                'media' => 1,
                'hashtags' => 1,
                'location' => 1,
                'counters' => 1,
                'latest_comments' => 1,
                'created_at' => 1,
            ]],
        ];

        return response()->json([
            'data' => iterator_to_array(
                DB::connection('mongodb')->getDatabase()
                    ->selectCollection('follows')
                    ->aggregate($pipeline)
            ),
        ]);
    }

    public function topCreators(): JsonResponse
    {
        $pipeline = [
            ['$group' => [
                '_id' => '$author_id',
                'author' => ['$first' => '$author'],
                'likes' => ['$sum' => '$counters.likes'],
                'comments' => ['$sum' => '$counters.comments'],
                'shares' => ['$sum' => '$counters.shares'],
                'post_count' => ['$sum' => 1],
            ]],
            ['$addFields' => [
                'interaction_score' => [
                    '$add' => [
                        '$likes',
                        ['$multiply' => ['$comments', 2]],
                        ['$multiply' => ['$shares', 3]],
                    ],
                ],
            ]],
            ['$sort' => ['interaction_score' => -1, 'post_count' => -1]],
            ['$limit' => 5],
            ['$project' => [
                '_id' => 0,
                'author' => 1,
                'likes' => 1,
                'comments' => 1,
                'shares' => 1,
                'post_count' => 1,
                'interaction_score' => 1,
            ]],
        ];

        return response()->json([
            'data' => iterator_to_array($this->posts()->aggregate($pipeline)),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $term = preg_quote(trim($data['q']), '/');
        $pipeline = [
            ['$match' => [
                '$or' => [
                    ['text' => ['$regex' => $term, '$options' => 'i']],
                    ['hashtags' => ['$regex' => $term, '$options' => 'i']],
                ],
            ]],
            ['$group' => [
                '_id' => '$author_id',
                'author' => ['$first' => '$author'],
                'matching_posts' => ['$sum' => 1],
                'latest_post_at' => ['$max' => '$created_at'],
            ]],
            ['$sort' => ['matching_posts' => -1, 'latest_post_at' => -1]],
            ['$limit' => 10],
            ['$project' => [
                '_id' => 0,
                'author' => 1,
                'matching_posts' => 1,
                'latest_post_at' => 1,
            ]],
        ];

        return response()->json([
            'query' => trim($data['q']),
            'data' => iterator_to_array($this->posts()->aggregate($pipeline)),
        ]);
    }

    private function posts()
    {
        return DB::connection('mongodb')->getDatabase()->selectCollection('posts');
    }
}
