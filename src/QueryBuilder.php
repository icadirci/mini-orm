<?php

namespace ORM;

use ORM\Relations\BelongsTo;
use ORM\Relations\BelongsToMany;
use ORM\Relations\HasMany;
use ORM\Relations\HasOne;
use ORM\Relations\Relation;

class QueryBuilder
{
    protected string $table;
    protected array $wheres = [];
    protected array $bindings = [];
    protected string $order = '';
    protected string $limit = '';
    protected ?Model $model = null;
    protected array $with = [];

    /**
     * Query Builder Constructor
     * 
     * @param string $table
     */
    public function __construct(string $table, ?Model $model = null)
    {
        $this->table = $table;
        $this->model = $model;
    }

    /**
     * Add a WHERE clause
     */
    public function where(string $column, $value, string $operator = "="): static
    {
        $this->wheres[] = "$column $operator ?";
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * Add a WHERE IN clause
     * 
     * @param string $column
     * @param array $values
     * @return static
     */
    public function whereIn(string $column, array $values): static
    {
        if (empty($values)) {
            $this->wheres[] = '1 = 0';
            return $this;
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = "$column IN ($placeholders)";
        array_push($this->bindings, ...$values);

        return $this;
    }

    /**
     * Specify relations to eager load
     * 
     * @param mixed $relations
     * @return static
     */
    public function with($relations): static
    {
        if (!$this->model) {
            return $this;
        }

        if (!is_array($relations)) {
            $relations = func_get_args();
        }

        foreach ($relations as $relation) {
            if (is_string($relation)) {
                $this->with[$relation] = true;
            }
        }

        return $this;
    }

    /**
     * Add ORDER BY clause
     */
    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->order = " ORDER BY $column $direction";
        return $this;
    }

    /**
     * Add LIMIT clause
     */
    public function limit(int $limit): static
    {
        $this->limit = " LIMIT $limit";
        return $this;
    }

    /**
     * Execute the query and get results
     */
    public function get(): array
    {
        $sql = "SELECT * FROM {$this->table}";

        if ($this->wheres) {
            $sql .= " WHERE " . implode(' AND ', $this->wheres);
        }

        $sql .= $this->order . $this->limit;

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($this->bindings);

        $results = $stmt->fetchAll();

        if (!$this->model) {
            return $results;
        }

        if (!empty($results) && !empty($this->with)) {
            $results = $this->eagerLoad($results);
        }

        return array_map(function ($row) {
            return $this->hydrateModel($row);
        }, $results);
    }

    /**
     * Get the first result
     */
    public function first(): ?Model
    {
        $this->limit(1);
        $result = $this->get();
        return $result[0] ?? null;
    }

    /**
     * Check if any records exist for the query
     *
     * @return bool
     */
    public function exists(): bool
    {
        $sql = "SELECT 1 FROM {$this->table}";

        if ($this->wheres) {
            $sql .= " WHERE " . implode(' AND ', $this->wheres);
        }

        $sql .= " LIMIT 1";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($this->bindings);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Count the number of records for the query
     * 
     * @return int
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";

        if ($this->wheres) {
            $sql .= " WHERE " . implode(' AND ', $this->wheres);
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($this->bindings);

        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
    }

    protected function eagerLoad(array $rows): array
    {
        foreach (array_keys($this->with) as $relation) {
            $rows = $this->eagerLoadRelation($rows, $relation);
        }

        return $rows;
    }

    /**
     * Eager load a specific relation
     * 
     * @param array $rows
     * @param string $relationName
     * @return array
     */
    protected function eagerLoadRelation(array $rows, string $relationName): array
    {
        $relation = $this->getRelationInstance($relationName);

        if (!$relation) {
            return $rows;
        }

        if ($relation instanceof HasMany) {
            return $this->eagerLoadHasMany($rows, $relation, $relationName);
        }

        if ($relation instanceof HasOne) {
            return $this->eagerLoadHasOne($rows, $relation, $relationName);
        }

        if ($relation instanceof BelongsTo) {
            return $this->eagerLoadBelongsTo($rows, $relation, $relationName);
        }

        if ($relation instanceof BelongsToMany) {
            return $this->eagerLoadBelongsToMany($rows, $relation, $relationName);
        }

        return $rows;
    }

    /**
     * Get the relation instance from the model
     * 
     * @param string $relationName
     * @return Relation|null
     */
    protected function getRelationInstance(string $relationName): ?Relation
    {
        if (!$this->model || !method_exists($this->model, $relationName)) {
            return null;
        }

        $method = new \ReflectionMethod($this->model, $relationName);
        $arguments = [];

        if ($method->getNumberOfParameters() > 0) {
            $parameter = $method->getParameters()[0];

            if ($parameter->isOptional()) {
                $arguments[] = true;
            }
        }

        $result = $method->invokeArgs($this->model, $arguments);

        return $result instanceof Relation ? $result : null;
    }

    /**
     * Eager load hasMany relation
     * 
     * @param array $rows
     * @param Relation $relation
     * @param string $name
     * @return array
     */
    protected function eagerLoadHasMany(array $rows, Relation $relation, string $name): array
    {
        $localKey = $relation->getLocalKey();
        $foreignKey = $relation->getForeignKey();

        $keys = [];
        foreach ($rows as $row) {
            if ($this->rowHasKey($row, $localKey)) {
                $value = $this->getRowValue($row, $localKey);
                if ($value !== null) {
                    $keys[] = $value;
                }
            }
        }

        $keys = array_values(array_unique($keys));

        if (empty($keys)) {
            foreach ($rows as &$row) {
                $this->setRowValue($row, $name, []);
            }
            unset($row);

            return $rows;
        }

        $relatedClass = $relation->getRelatedClass();
        $relatedRows = $relatedClass::whereIn($foreignKey, $keys)->get();

        $grouped = [];
        foreach ($relatedRows as $relatedRow) {
            if (!$this->rowHasKey($relatedRow, $foreignKey)) {
                continue;
            }

            $key = $this->getRowValue($relatedRow, $foreignKey);
            if ($key !== null) {
                $grouped[$key][] = $relatedRow;
            }
        }

        foreach ($rows as &$row) {
            $key = $this->getRowValue($row, $localKey);
            $this->setRowValue(
                $row,
                $name,
                ($key !== null && isset($grouped[$key])) ? $grouped[$key] : []
            );
        }
        unset($row);

        return $rows;
    }

    /**
     * Eager load hasOne relation
     * 
     * @param array $rows
     * @param HasOne $relation
     * @param string $name
     * @return array
     */
    protected function eagerLoadHasOne(array $rows, HasOne $relation, string $name): array
    {
        $rows = $this->eagerLoadHasMany($rows, $relation, $name);

        foreach ($rows as &$row) {
            $current = $this->getRowValue($row, $name);
            $this->setRowValue($row, $name, $current[0] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Eager load belongsTo relation
     * 
     * @param array $rows
     * @param BelongsTo $relation
     * @param string $name
     * @return array
     */
    protected function eagerLoadBelongsTo(array $rows, BelongsTo $relation, string $name): array
    {
        $foreignKey = $relation->getForeignKey();
        $ownerKey = $relation->getLocalKey();

        $ids = [];
        foreach ($rows as $row) {
            if ($this->rowHasKey($row, $foreignKey)) {
                $value = $this->getRowValue($row, $foreignKey);
                if ($value !== null) {
                    $ids[] = $value;
                }
            }
        }

        $ids = array_values(array_unique($ids));

        if (empty($ids)) {
            foreach ($rows as &$row) {
                $this->setRowValue($row, $name, null);
            }
            unset($row);

            return $rows;
        }

        $relatedClass = $relation->getRelatedClass();
        $relatedRows = $relatedClass::whereIn($ownerKey, $ids)->get();

        $dictionary = [];
        foreach ($relatedRows as $relatedRow) {
            if (!$this->rowHasKey($relatedRow, $ownerKey)) {
                continue;
            }

            $dictionary[$this->getRowValue($relatedRow, $ownerKey)] = $relatedRow;
        }

        foreach ($rows as &$row) {
            $foreignValue = $this->getRowValue($row, $foreignKey);
            $this->setRowValue(
                $row,
                $name,
                ($foreignValue !== null && array_key_exists($foreignValue, $dictionary))
                    ? $dictionary[$foreignValue]
                    : null
            );
        }
        unset($row);

        return $rows;
    }

    /**
     * Eager load belongsToMany relation
     * 
     * @param array $rows
     * @param BelongsToMany $relation
     * @param string $name
     * @return array
     */
    protected function eagerLoadBelongsToMany(array $rows, BelongsToMany $relation, string $name): array
    {
        $localKey = $relation->getLocalKey();
        $foreignPivotKey = $relation->getForeignPivotKey();
        $relatedPivotKey = $relation->getRelatedPivotKey();
        $relatedKey = $relation->getRelatedKey();

        $parentKeys = [];
        foreach ($rows as $row) {
            if ($this->rowHasKey($row, $localKey)) {
                $value = $this->getRowValue($row, $localKey);
                if ($value !== null) {
                    $parentKeys[] = $value;
                }
            }
        }

        $parentKeys = array_values(array_unique($parentKeys));

        if (empty($parentKeys)) {
            foreach ($rows as &$row) {
                $this->setRowValue($row, $name, []);
            }
            unset($row);

            return $rows;
        }

        $placeholders = implode(', ', array_fill(0, count($parentKeys), '?'));
        $sql = sprintf(
            'SELECT %s, %s FROM %s WHERE %s IN (%s)',
            $foreignPivotKey,
            $relatedPivotKey,
            $relation->getPivotTable(),
            $foreignPivotKey,
            $placeholders
        );

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($parentKeys);
        $pivotRows = $stmt->fetchAll();

        $pivotMap = [];
        $relatedIds = [];

        foreach ($pivotRows as $pivotRow) {
            if (!isset($pivotRow[$foreignPivotKey], $pivotRow[$relatedPivotKey])) {
                continue;
            }

            $pivotMap[$pivotRow[$foreignPivotKey]][] = $pivotRow[$relatedPivotKey];
            $relatedIds[] = $pivotRow[$relatedPivotKey];
        }

        $relatedIds = array_values(array_unique($relatedIds));

        if (empty($relatedIds)) {
            foreach ($rows as &$row) {
                $this->setRowValue($row, $name, []);
            }
            unset($row);

            return $rows;
        }

        $relatedClass = $relation->getRelatedClass();
        $relatedRows = $relatedClass::whereIn($relatedKey, $relatedIds)->get();

        $relatedMap = [];
        foreach ($relatedRows as $relatedRow) {
            if (!$this->rowHasKey($relatedRow, $relatedKey)) {
                continue;
            }

            $key = $this->getRowValue($relatedRow, $relatedKey);
            if ($key !== null) {
                $relatedMap[$key] = $relatedRow;
            }
        }

        foreach ($rows as &$row) {
            $key = $this->getRowValue($row, $localKey);
            $relatedCollection = [];

            if ($key !== null && isset($pivotMap[$key])) {
                foreach ($pivotMap[$key] as $relatedId) {
                    if (isset($relatedMap[$relatedId])) {
                        $relatedCollection[] = $relatedMap[$relatedId];
                    }
                }
            }

            $this->setRowValue($row, $name, $relatedCollection);
        }
        unset($row);

        return $rows;
    }

    /**
     * Hydrate a model from a database row
     * 
     * @param mixed $row
     * @return Model
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    protected function hydrateModel($row): Model
    {
        if ($row instanceof Model) {
            return $row;
        }

        if (!is_array($row)) {
            throw new \InvalidArgumentException('Unable to hydrate model from non-array row.');
        }

        return $this->model->newFromBuilder($row);
    }

    /**
     * Check if the row has a specific key
     * 
     * @param mixed $row
     * @param string $key
     * @return bool
     */
    protected function rowHasKey($row, string $key): bool
    {
        if (is_array($row)) {
            return array_key_exists($key, $row);
        }

        if ($row instanceof Model) {
            return $row->offsetExists($key);
        }

        return false;
    }

    /**
     * Get the value of a specific key from the row
     * 
     * @param mixed $row
     * @param string $key
     * @return mixed
     */
    protected function getRowValue($row, string $key)
    {
        if (is_array($row)) {
            return $row[$key] ?? null;
        }

        if ($row instanceof Model) {
            return $row[$key] ?? null;
        }

        return null;
    }

    /**
     * Set the value of a specific key in the row
     * 
     * @param mixed $row
     * @param string $key
     * @param mixed $value 
     * @return void
     */
    protected function setRowValue(&$row, string $key, $value): void
    {
        if (is_array($row)) {
            $row[$key] = $value;
            return;
        }

        if ($row instanceof Model) {
            $row[$key] = $value;
        }
    }
}
