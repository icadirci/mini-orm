<?php

namespace ORM\Relations;

use ORM\Database;

class BelongsToMany extends Relation
{
    protected string $pivotTable;
    protected string $foreignPivotKey;
    protected string $relatedPivotKey;

    public function __construct(
        object $parent,
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        string $localKey = 'id',
        string $relatedKey = 'id'
    ) {
        parent::__construct($parent, $related, $foreignPivotKey, $localKey);

        $this->pivotTable = $pivotTable;
        $this->foreignPivotKey = $foreignPivotKey;
        $this->relatedPivotKey = $relatedPivotKey;
        $this->relatedKey = $relatedKey;
    }

    public function get()
    {
        $db = Database::getConnection();

        $pivotSql = "SELECT {$this->relatedPivotKey} FROM {$this->pivotTable} 
                     WHERE {$this->foreignPivotKey} = ?";
        $pivotStmt = $db->prepare($pivotSql);
        $pivotStmt->execute([$this->parent->{$this->localKey}]);

        $ids = $pivotStmt->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($ids)) {
            return [];
        }

        $relatedClass = $this->related;

        return $relatedClass::whereIn($this->relatedKey, $ids)->get();
    }

    public function getPivotTable(): string
    {
        return $this->pivotTable;
    }

    public function getForeignPivotKey(): string
    {
        return $this->foreignPivotKey;
    }

    public function getRelatedPivotKey(): string
    {
        return $this->relatedPivotKey;
    }
}
