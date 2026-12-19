<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;

final class MongoIds
{
    public static function parse(string $value): ObjectId
    {
        if (! ObjectId::isValid($value)) {
            throw ValidationException::withMessages([
                'id' => 'ID MongoDB tidak valid.',
            ]);
        }

        return new ObjectId($value);
    }

    public static function equals(mixed $left, mixed $right): bool
    {
        return (string) $left === (string) $right;
    }
}
