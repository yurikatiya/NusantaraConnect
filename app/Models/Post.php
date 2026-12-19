<?php

namespace App\Models;

class Post extends MongoModel
{
    protected $collection = 'posts';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
