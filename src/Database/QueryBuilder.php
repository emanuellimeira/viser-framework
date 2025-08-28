<?php

namespace Viser\Database;

use PDO;
use PDOStatement;
use PDOException;
use InvalidArgumentException;

/**
 * Query Builder class for building and executing database queries
 * Provides fluent interface for building complex queries with SQL injection protection
 */
class QueryBuilder
{
    /**
     * The database connection instance
     */
    protected PDO $connection;

    /**
     * The table which the query is targeting
     */
    protected string $table = '';

    /**
     * The columns that should be returned
     */
    protected array $columns = ['*'];

    /**
     * The where constraints for the query
     */
    protected array $wheres = [];

    /**
     * The orderings for the query
     */
    protected array $orders = [];

    /**
     * The maximum number of records to return
     */
    protected ?int $limit = null;

    /**
     * The number of records to skip
     */
    protected ?int $offset = null;

    /**
     * The joins for the query
     */
    protected array $joins = [];

    /**
     * The grouping for the query
     */
    protected array $groups = [];

    /**
     * The having constraints for the query
     */
    protected array $havings = [];

    /**
     * All of the available clause operators
     */
    protected array $operators = [
        '=', '<', '>', '<=', '>=', '<>', '!=', '<=>',
        'like', 'like binary', 'not like', 'ilike',
        '&', '|', '^', '<<', '>>',
        'rlike', 'not rlike', 'regexp', 'not regexp',
        '~', '~*', '!~', '!~*', 'similar to',
        'not similar to', 'not ilike', '~~*', '!~~*',
    ];

    /**
     * Bound parameters for the query
     */
    protected array $bindings = [];

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Set the table which the query is targeting
     */
    public function table(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    /**
     * Set the columns to be selected
     */
    public function select(array $columns = ['*']): self
    {
        $this->columns = $columns;
        return $this;
    }

    /**
     * Add a basic where clause to the query
     */
    public function where(string $column, string $operator, $value): self
    {
        if (!in_array(strtolower($operator), $this->operators)) {
            throw new InvalidArgumentException("Invalid operator: {$operator}");
        }

        $this->wheres[] = [
            'type' => 'basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => 'and'
        ];

        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Add an "or where" clause to the query
     */
    public function orWhere(string $column, string $operator, $value): self
    {
        if (!in_array(strtolower($operator), $this->operators)) {
            throw new InvalidArgumentException("Invalid operator: {$operator}");
        }

        $this->wheres[] = [
            'type' => 'basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => 'or'
        ];

        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Add a "where in" clause to the query
     */
    public function whereIn(string $column, array $values): self
    {
        $this->wheres[] = [
            'type' => 'in',
            'column' => $column,
            'values' => $values,
            'boolean' => 'and'
        ];

        foreach ($values as $value) {
            $this->bindings[] = $value;
        }

        return $this;
    }

    /**
     * Add a "where not in" clause to the query
     */
    public function whereNotIn(string $column, array $values): self
    {
        $this->wheres[] = [
            'type' => 'not_in',
            'column' => $column,
            'values' => $values,
            'boolean' => 'and'
        ];

        foreach ($values as $value) {
            $this->bindings[] = $value;
        }

        return $this;
    }

    /**
     * Add a "where null" clause to the query
     */
    public function whereNull(string $column): self
    {
        $this->wheres[] = [
            'type' => 'null',
            'column' => $column,
            'boolean' => 'and'
        ];

        return $this;
    }

    /**
     * Add a "where not null" clause to the query
     */
    public function whereNotNull(string $column): self
    {
        $this->wheres[] = [
            'type' => 'not_null',
            'column' => $column,
            'boolean' => 'and'
        ];

        return $this;
    }

    /**
     * Add an "order by" clause to the query
     */
    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtolower($direction);
        
        if (!in_array($direction, ['asc', 'desc'])) {
            throw new InvalidArgumentException("Order direction must be 'asc' or 'desc'");
        }

        $this->orders[] = [
            'column' => $column,
            'direction' => $direction
        ];

        return $this;
    }

    /**
     * Set the "limit" value of the query
     */
    public function limit(int $value): self
    {
        if ($value >= 0) {
            $this->limit = $value;
        }

        return $this;
    }

    /**
     * Set the "offset" value of the query
     */
    public function offset(int $value): self
    {
        if ($value >= 0) {
            $this->offset = $value;
        }

        return $this;
    }

    /**
     * Add a join clause to the query
     */
    public function join(string $table, string $first, string $operator, string $second, string $type = 'inner'): self
    {
        $this->joins[] = [
            'type' => $type,
            'table' => $table,
            'first' => $first,
            'operator' => $operator,
            'second' => $second
        ];

        return $this;
    }

    /**
     * Add a left join to the query
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'left');
    }

    /**
     * Add a right join to the query
     */
    public function rightJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'right');
    }

    /**
     * Add a "group by" clause to the query
     */
    public function groupBy(string ...$groups): self
    {
        foreach ($groups as $group) {
            $this->groups[] = $group;
        }

        return $this;
    }

    /**
     * Add a "having" clause to the query
     */
    public function having(string $column, string $operator, $value): self
    {
        $this->havings[] = [
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => 'and'
        ];

        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Execute the query and get the first result
     */
    public function first(): ?array
    {
        $results = $this->limit(1)->get();
        return $results[0] ?? null;
    }

    /**
     * Execute the query as a "select" statement
     */
    public function get(): array
    {
        $sql = $this->toSql();
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->execute($this->bindings);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new PDOException("Query execution failed: " . $e->getMessage());
        }
    }

    /**
     * Get the count of the total records for the query
     */
    public function count(): int
    {
        $original = $this->columns;
        $this->columns = ['COUNT(*) as count'];
        
        $result = $this->first();
        $this->columns = $original;
        
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Insert new records into the database
     */
    public function insert(array $values): bool
    {
        if (empty($values)) {
            return true;
        }

        // Handle single row insert
        if (!isset($values[0])) {
            $values = [$values];
        }

        $columns = array_keys($values[0]);
        $placeholders = '(' . str_repeat('?,', count($columns) - 1) . '?)';
        
        if (count($values) > 1) {
            $placeholders = str_repeat($placeholders . ',', count($values) - 1) . $placeholders;
        }

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") VALUES {$placeholders}";

        $bindings = [];
        foreach ($values as $row) {
            foreach ($columns as $column) {
                $bindings[] = $row[$column] ?? null;
            }
        }

        try {
            $statement = $this->connection->prepare($sql);
            return $statement->execute($bindings);
        } catch (PDOException $e) {
            throw new PDOException("Insert operation failed: " . $e->getMessage());
        }
    }

    /**
     * Update records in the database
     */
    public function update(array $values): bool
    {
        if (empty($values)) {
            return true;
        }

        $columns = [];
        $updateBindings = [];
        
        foreach ($values as $column => $value) {
            $columns[] = "{$column} = ?";
            $updateBindings[] = $value;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $columns);
        
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . $this->buildWheres();
        }

        $allBindings = array_merge($updateBindings, $this->bindings);

        try {
            $statement = $this->connection->prepare($sql);
            return $statement->execute($allBindings);
        } catch (PDOException $e) {
            throw new PDOException("Update operation failed: " . $e->getMessage());
        }
    }

    /**
     * Delete records from the database
     */
    public function delete(): bool
    {
        $sql = "DELETE FROM {$this->table}";
        
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . $this->buildWheres();
        }

        try {
            $statement = $this->connection->prepare($sql);
            return $statement->execute($this->bindings);
        } catch (PDOException $e) {
            throw new PDOException("Delete operation failed: " . $e->getMessage());
        }
    }

    /**
     * Get the SQL representation of the query
     */
    public function toSql(): string
    {
        $sql = "SELECT " . implode(', ', $this->columns) . " FROM {$this->table}";

        if (!empty($this->joins)) {
            $sql .= ' ' . $this->buildJoins();
        }

        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . $this->buildWheres();
        }

        if (!empty($this->groups)) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }

        if (!empty($this->havings)) {
            $sql .= ' HAVING ' . $this->buildHavings();
        }

        if (!empty($this->orders)) {
            $sql .= ' ORDER BY ' . $this->buildOrders();
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }

    /**
     * Build the where clauses
     */
    protected function buildWheres(): string
    {
        $sql = [];

        foreach ($this->wheres as $index => $where) {
            $boolean = $index === 0 ? '' : " {$where['boolean']} ";

            switch ($where['type']) {
                case 'basic':
                    $sql[] = $boolean . "{$where['column']} {$where['operator']} ?";
                    break;
                case 'in':
                    $placeholders = str_repeat('?,', count($where['values']) - 1) . '?';
                    $sql[] = $boolean . "{$where['column']} IN ({$placeholders})";
                    break;
                case 'not_in':
                    $placeholders = str_repeat('?,', count($where['values']) - 1) . '?';
                    $sql[] = $boolean . "{$where['column']} NOT IN ({$placeholders})";
                    break;
                case 'null':
                    $sql[] = $boolean . "{$where['column']} IS NULL";
                    break;
                case 'not_null':
                    $sql[] = $boolean . "{$where['column']} IS NOT NULL";
                    break;
            }
        }

        return implode('', $sql);
    }

    /**
     * Build the join clauses
     */
    protected function buildJoins(): string
    {
        $sql = [];

        foreach ($this->joins as $join) {
            $type = strtoupper($join['type']);
            $sql[] = "{$type} JOIN {$join['table']} ON {$join['first']} {$join['operator']} {$join['second']}";
        }

        return implode(' ', $sql);
    }

    /**
     * Build the order clauses
     */
    protected function buildOrders(): string
    {
        $sql = [];

        foreach ($this->orders as $order) {
            $sql[] = "{$order['column']} " . strtoupper($order['direction']);
        }

        return implode(', ', $sql);
    }

    /**
     * Build the having clauses
     */
    protected function buildHavings(): string
    {
        $sql = [];

        foreach ($this->havings as $index => $having) {
            $boolean = $index === 0 ? '' : " {$having['boolean']} ";
            $sql[] = $boolean . "{$having['column']} {$having['operator']} ?";
        }

        return implode('', $sql);
    }

    /**
     * Get the current query bindings
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }

    /**
     * Reset the query builder
     */
    public function reset(): self
    {
        $this->table = '';
        $this->columns = ['*'];
        $this->wheres = [];
        $this->orders = [];
        $this->limit = null;
        $this->offset = null;
        $this->joins = [];
        $this->groups = [];
        $this->havings = [];
        $this->bindings = [];

        return $this;
    }
}