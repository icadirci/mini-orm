<?php

namespace ORM;

use ORM\Relations\BelongsTo;
use ORM\Relations\BelongsToMany;
use ORM\Relations\HasMany;
use ORM\Relations\HasOne;
use ORM\Relations\Relation;

abstract class Model implements \ArrayAccess
{
    protected string $table;
    protected array $fillable = [];
    protected array $attributes = [];

    public function __construct(array $attributes = [])
    {
        if (!empty($attributes)) {
            $this->fill($attributes);
        }
    }

    /**
     * Start a new query builder instance for the model.
     */
    public static function query(): QueryBuilder
    {
        $instance = new static;
        return new QueryBuilder($instance->table, $instance);
    }

    /**
     * Find a record by its primary key.
     */
    public static function find(int $id): ?static
    {
        return static::query()->where('id', $id)->first();
    }

    /**
     * Create a new record.
     */
    public static function create(array $data): ?static
    {
        $instance = new static;
        $fields = array_intersect_key($data, array_flip($instance->fillable));

        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));

        $sql = "INSERT INTO {$instance->table} ({$columns}) VALUES ({$placeholders})";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute(array_values($fields));

        return static::find((int) Database::getConnection()->lastInsertId());
    }

    /**
     * Update a record by its primary key.
     */
    public static function update(int $id, array $data): bool
    {
        $instance = new static;
        $fields = array_intersect_key($data, array_flip($instance->fillable));

        $set = implode(', ', array_map(static fn($field) => "{$field} = ?", array_keys($fields)));

        $sql = "UPDATE {$instance->table} SET {$set} WHERE id = ?";

        $stmt = Database::getConnection()->prepare($sql);
        $statementData = array_values($fields);
        $statementData[] = $id;

        return $stmt->execute($statementData);
    }

    /**
     * Delete a record by its primary key.
     */
    public static function delete(int $id): bool
    {
        $instance = new static;
        $sql = "DELETE FROM {$instance->table} WHERE id = ?";
        $stmt = Database::getConnection()->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Check if record exists matching conditions.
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
     * Create a belongs-to relationship.
     */
    public function belongsTo(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new BelongsTo($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Create a has-many relationship.
     */
    public function hasMany(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new HasMany($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Create a has-one relationship.
     */
    public function hasOne(string $related, string $foreignKey, string $localKey = 'id', bool $returnRelation = false)
    {
        $relation = new HasOne($this, $related, $foreignKey, $localKey);

        return $returnRelation ? $relation : $relation->get();
    }

    /**
     * Create a belongs-to-many relationship.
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
     * Handle dynamic static method calls to the query builder.
     */
    public static function __callStatic($method, $args)
    {
        return static::query()->{$method}(...$args);
    }

    /**
     * Populate the model with the given attributes.
     */
    public function fill(array $attributes): void
    {
        $this->attributes = $attributes;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Get a specific attribute value.
     * 
     * @param string $key
     * @return mixed
     */
    public function getAttribute(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Set a specific attribute value.
     * 
     * @param string $key
     * @param mixed $value
     */
    public function setAttribute(string $key, $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Create a new model instance from database row.
     * 
     * @param array $attributes
     * @return static
     */
    public function newFromBuilder(array $attributes): static
    {
        $model = new static;
        $model->fill($attributes);

        return $model;
    }

    /**
     * Magic method to get attributes and relationships.
     * 
     * @param string $name
     * @return mixed
     */
    public function __get($name)
    {
        if (array_key_exists($name, $this->attributes)) {
            return $this->attributes[$name];
        }

        if (property_exists($this, $name)) {
            return $this->{$name};
        }

        if (method_exists($this, $name)) {
            $relation = $this->{$name}(true);

            return $relation instanceof Relation
                ? $relation->get()
                : $relation;
        }

        return null;
    }

    /**
     * Set a specific attribute value.
     *
     * @param string $name
     * @param mixed $value
     */
    public function __set($name, $value): void
    {
        $this->setAttribute($name, $value);
    }

    /**
     * Check if an attribute exists.
     * 
     * @param string $name
     * @return bool
     */
    public function __isset($name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    /**
     * ArrayAccess methods
     * 
     * @param mixed $offset
     * @return bool
     */
    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->attributes);
    }

    /**
     * @param mixed $offset
     * 
     * @return mixed
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->__get($offset);
    }

    /**
     * 
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            return;
        }

        $this->setAttribute($offset, $value);
    }

    /**
     * @param mixed $offset
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->attributes[$offset]);
    }

    /**
     * Convert the model to an array.
     * 
     *  * @return array
     */
    public function toArray(): array
    {
        return $this->attributes;
    }
}
