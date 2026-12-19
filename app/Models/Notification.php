<?php

namespace App\Models;

class Notification extends MongoModel
{
    protected $collection = 'notifications';

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
