<?php

namespace ORM\Relations;

use ORM\Database;
use ORM\QueryBuilder;

abstract class Relation
{
    protected object $parent;
    protected string $related;
    protected string $foreignKey;
    protected string $localKey;
    protected string $relatedKey = 'id';

    public function __construct(object $parent, string $related, string $foreignKey, string $localKey)
    {
        $this->parent = $parent;
        $this->related = $related;
        $this->foreignKey = $foreignKey;
        $this->localKey = $localKey;
    }

    abstract public function get();

    public function getRelatedClass(): string
    {
        return $this->related;
    }

    public function getForeignKey(): string
    {
        return $this->foreignKey;
    }

    public function getLocalKey(): string
    {
        return $this->localKey;
    }

    public function getRelatedKey(): string
    {
        return $this->relatedKey;
    }
}
