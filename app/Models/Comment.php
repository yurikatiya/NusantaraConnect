<?php

namespace App\Models;

class Comment extends MongoModel
{
    protected $collection = 'comments';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
