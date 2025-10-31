<?php

namespace ORM;

class QueryBuilder
{
    protected string $table;
    protected array $wheres = [];
    protected array $bindings = [];
    protected string $order = '';
    protected string $limit = '';

    /**
     * Query Builder Constructor
     * 
     * @param string $table
     */
    public function __construct(string $table)
    {
        $this->table = $table;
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
        
        return $stmt->fetchAll();
    }

    /**
     * Get the first result
     */
    public function first(): ?array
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
}
