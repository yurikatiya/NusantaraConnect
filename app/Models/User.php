<?php

namespace App\Models;

class User extends MongoModel
{
    protected $collection = 'users';

    protected $hidden = [
        'password',
        'auth_token_hash',
        'auth_token_created_at',
    ];

    protected function casts(): array
    {
        return [
            'auth_token_created_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
