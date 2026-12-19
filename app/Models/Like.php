<?php

namespace App\Models;

class Like extends MongoModel
{
    protected $collection = 'likes';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
