<?php
declare(strict_types=1);

namespace App\Repositories;

use MongoDB\Database;

final class UserRepository
{
    private \MongoDB\Collection $col;

    public function __construct(Database $db)
    {
        $this->col = $db->selectCollection('users');
        $this->col->createIndex(['email' => 1], ['unique' => true]);
    }

    public function findByEmail(string $email): ?array
    {
        $doc = $this->col->findOne(['email' => $email]);
        return $doc ? $this->normalize($doc) : null;
    }

    public function create(string $email, string $passwordHash): string
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('c');
        $res = $this->col->insertOne([
            'email' => $email,
            'password_hash' => $passwordHash,
            'created_at' => $now,
        ]);
        return (string)$res->getInsertedId();
    }

    private function normalize(\MongoDB\Model\BSONDocument $doc): array
    {
        $arr = $doc->getArrayCopy();
        $arr['_id'] = (string)$arr['_id'];
        return $arr;
    }
}