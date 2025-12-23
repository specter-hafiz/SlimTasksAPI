<?php
declare(strict_types=1);

namespace App\Utils;

use MongoDB\BSON\ObjectId;

final class Ids
{
    public static function toObjectId(string $id): ObjectId
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            throw new \InvalidArgumentException('Invalid ObjectId');
        }
        return new ObjectId($id);
    }
}