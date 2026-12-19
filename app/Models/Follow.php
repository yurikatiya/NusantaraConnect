<?php

namespace App\Models;

class Follow extends MongoModel
{
    protected $collection = 'follows';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
