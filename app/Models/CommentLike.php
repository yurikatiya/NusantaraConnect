<?php

namespace App\Models;

class CommentLike extends MongoModel
{
    protected $collection = 'comment_likes';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
