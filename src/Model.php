<?php

namespace ORM;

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
        return new QueryBuilder($instance->table);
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
