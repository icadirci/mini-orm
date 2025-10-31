<?php

namespace ORM;

use ORM\Relations\BelongsTo;
use ORM\Relations\BelongsToMany;
use ORM\Relations\HasMany;
use ORM\Relations\HasOne;

abstract class Model
{
    protected string $table;
    protected array $fillable = [];

    /**
     * Start a new query builder instance for the model
     * 
     * @return QueryBuilder
     */
    public static function query(): QueryBuilder
    {
        $instance = new static;
        return new QueryBuilder($instance->table, $instance);
    }

    /**
     * Find a record by its primary key
     * 
     * @param int $id
     * @return array|null
     */
    public static function find(int $id)
    {
        $instance = new static;
        return static::query()->where('id', $id)->first();
    }

    /**
     * Create a new record
     * 
     * @param array $data
     * @return array|null
     */
    public static function create(array $data)
    {
        $instance = new static;
        $fields = array_intersect_key($data, array_flip($instance->fillable));

        $columns = implode(", ", array_keys($fields));
        $placeholders = implode(", ", array_fill(0, count($fields), '?'));

        $sql = "INSERT INTO {$instance->table} ($columns) VALUES ($placeholders)";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute(array_values($fields));

        return static::find(Database::getConnection()->lastInsertId());
    }

    /**
     * Update a record by its primary key
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public static function update(int $id, array $data)
    {
        $instance = new static;
        $fields = array_intersect_key($data, array_flip($instance->fillable));

        $set = implode(", ", array_map(fn($f) => "$f = ?", array_keys($fields)));

        $sql = "UPDATE {$instance->table} SET $set WHERE id = ?";

        $stmt = Database::getConnection()->prepare($sql);
        $statementData = array_values($fields);
        $statementData[] = $id;

        return $stmt->execute($statementData);
    }

    /**
     * Delete a record by its primary key
     * 
     * @param int $id
     * @return bool
     */
    public static function delete(int $id)
    {
        $instance = new static;
        $sql = "DELETE FROM {$instance->table} WHERE id = ?";
        $stmt = Database::getConnection()->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Check if record exists matching conditions
     *
     * @param mixed ...$args
     * @return bool
     */
    public static function exists(): bool
    {
        return static::query()->exists();
    }

    public static function count(): int
    {
        return static::query()->count();
    }

    /**
     * Define a belongs to relationship
     * 
     * @param string $related
     * @param string $foreignKey
     * @param string $localKey
     * @return mixed
     */
    public function belongsTo(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new BelongsTo($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Define a has many relationship
     * 
     * @param string $related
     * @param string $foreignKey
     * @param string $localKey
     * @return mixed
     */
    public function hasMany(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new HasMany($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Define a has one relationship
     * 
     * @param string $related
     * @param string $foreignKey
     * @param string $localKey
     * @return mixed
     */
    public function hasOne(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new HasOne($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Define a belongs to many relationship
     * 
     * @param string $related
     * @param string $pivotTable
     * @param string $foreignPivotKey
     * @param string $relatedPivotKey
     * @param string $localKey
     * @param string $relatedKey
     * @return mixed
     */
    public function belongsToMany(
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        string $localKey = 'id',
        string $relatedKey = 'id',
        bool $returnRelation = false
    ) {
        $relation = new BelongsToMany(
            $this,
            $related,
            $pivotTable,
            $foreignPivotKey,
            $relatedPivotKey,
            $localKey,
            $relatedKey
        );

        return $returnRelation ? $relation : $relation->get();
    }


    /**
     * Handle dynamic static method calls to the query builder
     * 
     * @param string $method
     * @param array $args
     * @return mixed
     */
    public static function __callStatic($method, $args)
    {
        return static::query()->{$method}(...$args);
    }
}
