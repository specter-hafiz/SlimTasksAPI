<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Utils\Ids;
use MongoDB\Database;

final class TodoRepository
{
    private \MongoDB\Collection $col;

    public function __construct(Database $db)
    {
        $this->col = $db->selectCollection('todos');
        $this->col->createIndex(['user_id' => 1]);
        $this->col->createIndex(['created_at' => 1]);
    }

    public function findByUser(string $userId): array
    {
        $cursor = $this->col->find(
            ['user_id' => Ids::toObjectId($userId)],
            ['sort' => ['_id' => -1]]
        );
        $out = [];
        foreach ($cursor as $doc) {
            $out[] = $this->normalize($doc);
        }
        return $out;
    }

    public function create(string $userId, string $title): array
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('c');
        $doc = [
            'user_id' => Ids::toObjectId($userId),
            'title' => $title,
            'completed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $res = $this->col->insertOne($doc);
        $doc['_id'] = $res->getInsertedId();
        return $this->normalize(new \MongoDB\Model\BSONDocument($doc));
    }

    public function updateOwned(string $userId, string $todoId, ?string $title, ?bool $completed): bool
    {
        $set = [];
        if ($title !== null) $set['title'] = $title;
        if ($completed !== null) $set['completed'] = $completed;
        if (empty($set)) return true;
        $set['updated_at'] = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('c');

        $res = $this->col->updateOne(
            ['_id' => Ids::toObjectId($todoId), 'user_id' => Ids::toObjectId($userId)],
            ['$set' => $set]
        );
        return $res->getModifiedCount() > 0;
    }

    public function deleteOwned(string $userId, string $todoId): bool
    {
        $res = $this->col->deleteOne([
            '_id' => Ids::toObjectId($todoId),
            'user_id' => Ids::toObjectId($userId)
        ]);
        return $res->getDeletedCount() > 0;
    }

    private function normalize(\MongoDB\Model\BSONDocument $doc): array
    {
        $arr = $doc->getArrayCopy();
        return [
            'id' => (string)$arr['_id'],
            'title' => (string)$arr['title'],
            'completed' => (bool)$arr['completed'],
            'created_at' => (string)$arr['created_at'],
            'updated_at' => (string)$arr['updated_at'],
        ];
    }
}