<?php

namespace Viser\Database;

use Viser\Database\DatabaseManager;
use PDO;
use PDOException;
use InvalidArgumentException;

/**
 * Base Model class for ORM functionality
 * Provides CRUD operations with SQL injection protection
 */
abstract class Model
{
    /**
     * The table associated with the model
     */
    protected static string $table = '';

    /**
     * The primary key for the model
     */
    protected static string $primaryKey = 'id';

    /**
     * Attributes that are mass assignable
     */
    protected array $fillable = [];

    /**
     * Attributes that should be hidden for serialization
     */
    protected array $hidden = [];

    /**
     * The model's attributes
     */
    protected array $attributes = [];

    /**
     * The model's original attributes
     */
    protected array $original = [];

    /**
     * Indicates if the model exists in database
     */
    protected bool $exists = false;

    /**
     * Database connection instance
     */
    protected static ?PDO $connection = null;

    /**
     * Query builder instance
     */
    protected static ?QueryBuilder $queryBuilder = null;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
        $this->syncOriginal();
    }

    /**
     * Get the table name for the model
     */
    public static function getTable(): string
    {
        if (empty(static::$table)) {
            $className = basename(str_replace('\\', '/', static::class));
            static::$table = strtolower($className) . 's';
        }
        return static::$table;
    }

    /**
     * Get the primary key for the model
     */
    public static function getPrimaryKey(): string
    {
        return static::$primaryKey;
    }

    /**
     * Get database connection
     */
    protected static function getConnection(): PDO
    {
        if (static::$connection === null) {
            $dbManager = app('db');
            static::$connection = $dbManager->getConnection();
        }
        return static::$connection;
    }

    /**
     * Get query builder instance
     */
    protected static function getQueryBuilder(): QueryBuilder
    {
        if (static::$queryBuilder === null) {
            static::$queryBuilder = new QueryBuilder(static::getConnection());
        }
        return static::$queryBuilder;
    }

    /**
     * Fill the model with an array of attributes
     */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable($key)) {
                $this->setAttribute($key, $value);
            }
        }
        return $this;
    }

    /**
     * Determine if the given attribute may be mass assigned
     */
    public function isFillable(string $key): bool
    {
        return in_array($key, $this->fillable);
    }

    /**
     * Set a given attribute on the model
     */
    public function setAttribute(string $key, $value): self
    {
        $this->attributes[$key] = $value;
        return $this;
    }

    /**
     * Get an attribute from the model
     */
    public function getAttribute(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Sync the original attributes with the current
     */
    public function syncOriginal(): self
    {
        $this->original = $this->attributes;
        return $this;
    }

    /**
     * Determine if the model or any of the given attribute(s) have been modified
     */
    public function isDirty(?array $attributes = null): bool
    {
        if ($attributes === null) {
            return $this->attributes !== $this->original;
        }

        foreach ($attributes as $attribute) {
            if (($this->attributes[$attribute] ?? null) !== ($this->original[$attribute] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Save the model to the database
     */
    public function save(): bool
    {
        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    /**
     * Perform a model insert operation
     */
    protected function performInsert(): bool
    {
        if (empty($this->attributes)) {
            return true;
        }

        $query = static::getQueryBuilder();
        $result = $query->table(static::getTable())->insert($this->attributes);

        if ($result) {
            $this->exists = true;
            $this->syncOriginal();
            
            // Set the primary key if it was auto-generated
            $lastInsertId = static::getConnection()->lastInsertId();
            if ($lastInsertId && !isset($this->attributes[static::getPrimaryKey()])) {
                $this->setAttribute(static::getPrimaryKey(), $lastInsertId);
            }
        }

        return $result;
    }

    /**
     * Perform a model update operation
     */
    protected function performUpdate(): bool
    {
        if (!$this->isDirty()) {
            return true;
        }

        $primaryKey = static::getPrimaryKey();
        $primaryValue = $this->getAttribute($primaryKey);

        if ($primaryValue === null) {
            throw new InvalidArgumentException("Cannot update model without primary key value");
        }

        $query = static::getQueryBuilder();
        $result = $query->table(static::getTable())
            ->where($primaryKey, '=', $primaryValue)
            ->update($this->attributes);

        if ($result) {
            $this->syncOriginal();
        }

        return $result;
    }

    /**
     * Delete the model from the database
     */
    public function delete(): bool
    {
        if (!$this->exists) {
            return false;
        }

        $primaryKey = static::getPrimaryKey();
        $primaryValue = $this->getAttribute($primaryKey);

        if ($primaryValue === null) {
            return false;
        }

        $query = static::getQueryBuilder();
        $result = $query->table(static::getTable())
            ->where($primaryKey, '=', $primaryValue)
            ->delete();

        if ($result) {
            $this->exists = false;
        }

        return $result;
    }

    /**
     * Find a model by its primary key
     */
    public static function find($id): ?static
    {
        $query = static::getQueryBuilder();
        $result = $query->table(static::getTable())
            ->where(static::getPrimaryKey(), '=', $id)
            ->first();

        if ($result) {
            $model = new static($result);
            $model->exists = true;
            $model->syncOriginal();
            return $model;
        }

        return null;
    }

    /**
     * Find multiple models by their primary keys
     */
    public static function findMany(array $ids): array
    {
        $query = static::getQueryBuilder();
        $results = $query->table(static::getTable())
            ->whereIn(static::getPrimaryKey(), $ids)
            ->get();

        $models = [];
        foreach ($results as $result) {
            $model = new static($result);
            $model->exists = true;
            $model->syncOriginal();
            $models[] = $model;
        }

        return $models;
    }

    /**
     * Get all models from the database
     */
    public static function all(): array
    {
        $query = static::getQueryBuilder();
        $results = $query->table(static::getTable())->get();

        $models = [];
        foreach ($results as $result) {
            $model = new static($result);
            $model->exists = true;
            $model->syncOriginal();
            $models[] = $model;
        }

        return $models;
    }

    /**
     * Create a new model instance and save it to the database
     */
    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    /**
     * Begin querying the model
     */
    public static function query(): QueryBuilder
    {
        return static::getQueryBuilder()->table(static::getTable());
    }

    /**
     * Add a basic where clause to the query
     */
    public static function where(string $column, string $operator, $value): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    /**
     * Convert the model instance to an array
     */
    public function toArray(): array
    {
        $attributes = $this->attributes;
        
        // Remove hidden attributes
        foreach ($this->hidden as $hidden) {
            unset($attributes[$hidden]);
        }

        return $attributes;
    }

    /**
     * Convert the model instance to JSON
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Dynamically retrieve attributes on the model
     */
    public function __get(string $key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Dynamically set attributes on the model
     */
    public function __set(string $key, $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Determine if an attribute exists on the model
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Unset an attribute on the model
     */
    public function __unset(string $key): void
    {
        unset($this->attributes[$key]);
    }
}