<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;
use Throwable;

final class MongoIds
{
    public static function parse(string $value): ObjectId
    {
        try {
            return new ObjectId($value);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'id' => 'ID MongoDB tidak valid.',
            ]);
        }
    }

    public static function equals(mixed $left, mixed $right): bool
    {
        return (string) $left === (string) $right;
    }
}
