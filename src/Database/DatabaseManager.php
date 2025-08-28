<?php

namespace Viser\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Illuminate\Container\Container;
use InvalidArgumentException;

class DatabaseManager
{
    /**
     * The application instance.
     */
    protected $app;

    /**
     * The database connection factory instance.
     */
    protected Capsule $capsule;

    /**
     * The active connection instances.
     */
    protected array $connections = [];

    /**
     * The custom connection resolvers.
     */
    protected array $extensions = [];

    /**
     * Create a new database manager instance.
     */
    public function __construct($app = null)
    {
        $this->app = $app;
        $this->capsule = new Capsule();
    }

    /**
     * Bootstrap the database connections.
     */
    public function bootstrap(): void
    {
        $this->setupCapsule();
        $this->addConnections();
        $this->bootEloquent();
    }

    /**
     * Get a database connection instance.
     */
    public function connection(?string $name = null): Connection
    {
        $name = $name ?: $this->getDefaultConnection();

        return $this->capsule->getConnection($name);
    }

    /**
     * Get the default connection name.
     */
    public function getDefaultConnection(): string
    {
        return $this->app ? config('database.default', 'mysql') : 'mysql';
    }

    /**
     * Set the default connection name.
     */
    public function setDefaultConnection(string $name): void
    {
        if ($this->app) {
            config(['database.default' => $name]);
        }
        
        $this->capsule->getDatabaseManager()->setDefaultConnection($name);
    }

    /**
     * Get all of the support drivers.
     */
    public function supportedDrivers(): array
    {
        return [
            'mysql', 'pgsql', 'sqlite', 'sqlsrv'
        ];
    }

    /**
     * Get all of the drivers that are actually available.
     */
    public function availableDrivers(): array
    {
        return array_intersect(
            $this->supportedDrivers(),
            str_replace('dblib', 'sqlsrv', \PDO::getAvailableDrivers())
        );
    }

    /**
     * Register an extension connection resolver.
     */
    public function extend(string $name, callable $resolver): void
    {
        $this->extensions[$name] = $resolver;
    }

    /**
     * Return all of the created connections.
     */
    public function getConnections(): array
    {
        return $this->capsule->getDatabaseManager()->getConnections();
    }

    /**
     * Get the database connection configuration.
     */
    public function getConfig(?string $name = null): array
    {
        $name = $name ?: $this->getDefaultConnection();

        $connections = $this->app ? config('database.connections', []) : $this->getDefaultConnections();

        if (is_null($config = $connections[$name] ?? null)) {
            throw new InvalidArgumentException("Database connection [{$name}] not configured.");
        }

        return $config;
    }

    /**
     * Prepare the database connection instance.
     */
    public function makeConnection(array $config): Connection
    {
        return $this->capsule->getConnection();
    }

    /**
     * Disconnect from the given database and remove from local cache.
     */
    public function purge(?string $name = null): void
    {
        $name = $name ?: $this->getDefaultConnection();

        $this->disconnect($name);

        unset($this->connections[$name]);
    }

    /**
     * Disconnect from the given database.
     */
    public function disconnect(?string $name = null): void
    {
        $name = $name ?: $this->getDefaultConnection();

        if (isset($this->connections[$name])) {
            $this->connections[$name]->disconnect();
        }
    }

    /**
     * Reconnect to the given database.
     */
    public function reconnect(?string $name = null): Connection
    {
        $this->disconnect($name);

        return $this->connection($name);
    }

    /**
     * Get the connection configuration.
     */
    protected function configuration(string $name): array
    {
        $name = $name ?: $this->getDefaultConnection();

        $connections = $this->app ? config('database.connections', []) : $this->getDefaultConnections();

        if (is_null($config = $connections[$name] ?? null)) {
            throw new InvalidArgumentException("Database connection [{$name}] not configured.");
        }

        return $config;
    }

    /**
     * Setup the Capsule instance.
     */
    protected function setupCapsule(): void
    {
        if ($this->app) {
            $this->capsule->setAsGlobal();
            // Event dispatcher is optional for basic database functionality
        }
    }

    /**
     * Add the configured connections to the Capsule.
     */
    protected function addConnections(): void
    {
        $connections = $this->app ? config('database.connections', []) : $this->getDefaultConnections();

        foreach ($connections as $name => $config) {
            $this->addConnection($config, $name);
        }
    }

    /**
     * Add a connection to the Capsule.
     */
    protected function addConnection(array $config, string $name): void
    {
        $this->capsule->addConnection($config, $name);
    }

    /**
     * Boot Eloquent ORM.
     */
    protected function bootEloquent(): void
    {
        $this->capsule->bootEloquent();
    }

    /**
     * Get default database connections configuration.
     */
    protected function getDefaultConnections(): array
    {
        return [
            'sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'mysql' => [
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => '3306',
                'database' => 'viser_framework',
                'username' => 'root',
                'password' => '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'engine' => null,
            ],
            'pgsql' => [
                'driver' => 'pgsql',
                'host' => '127.0.0.1',
                'port' => '5432',
                'database' => 'viser_framework',
                'username' => 'postgres',
                'password' => '',
                'charset' => 'utf8',
                'prefix' => '',
                'schema' => 'public',
                'sslmode' => 'prefer',
            ],
            'sqlsrv' => [
                'driver' => 'sqlsrv',
                'host' => 'localhost',
                'port' => '1433',
                'database' => 'viser_framework',
                'username' => 'sa',
                'password' => '',
                'charset' => 'utf8',
                'prefix' => '',
            ],
        ];
    }

    /**
     * Dynamically pass methods to the default connection.
     */
    public function __call(string $method, array $parameters)
    {
        return $this->connection()->$method(...$parameters);
    }
}