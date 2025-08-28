<?php

namespace Viser\Config;

use Illuminate\Support\Arr;

class ConfigManager
{
    /**
     * All of the configuration items.
     */
    protected array $items = [];

    /**
     * The application instance.
     */
    protected $app;

    /**
     * Create a new configuration repository.
     */
    public function __construct($app = null)
    {
        $this->app = $app;
    }

    /**
     * Bootstrap the configuration.
     */
    public function bootstrap(): void
    {
        $this->loadConfigurationFiles();
    }

    /**
     * Determine if the given configuration value exists.
     */
    public function has(string $key): bool
    {
        return Arr::has($this->items, $key);
    }

    /**
     * Get the specified configuration value.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->items, $key, $default);
    }

    /**
     * Get many configuration values.
     */
    public function getMany(array $keys): array
    {
        $config = [];

        foreach ($keys as $key => $default) {
            if (is_numeric($key)) {
                [$key, $default] = [$default, null];
            }

            $config[$key] = Arr::get($this->items, $key, $default);
        }

        return $config;
    }

    /**
     * Set a given configuration value.
     */
    public function set(array|string $key, mixed $value = null): void
    {
        $keys = is_array($key) ? $key : [$key => $value];

        foreach ($keys as $key => $value) {
            Arr::set($this->items, $key, $value);
        }
    }

    /**
     * Prepend a value onto an array configuration value.
     */
    public function prepend(string $key, mixed $value): void
    {
        $array = $this->get($key, []);

        array_unshift($array, $value);

        $this->set($key, $array);
    }

    /**
     * Push a value onto an array configuration value.
     */
    public function push(string $key, mixed $value): void
    {
        $array = $this->get($key, []);

        $array[] = $value;

        $this->set($key, $array);
    }

    /**
     * Get all of the configuration items for the application.
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Load the configuration files for the application.
     */
    protected function loadConfigurationFiles(): void
    {
        $configPath = $this->app ? $this->app->configPath() : getcwd() . '/config';

        if (!is_dir($configPath)) {
            return;
        }

        $files = glob($configPath . '/*.php');

        foreach ($files as $file) {
            $key = basename($file, '.php');
            $config = require $file;
            
            if (is_array($config)) {
                $this->set($key, $config);
            }
        }

        // Load default configurations if no config files exist
        if (empty($this->items)) {
            $this->loadDefaultConfigurations();
        }
    }

    /**
     * Load default configurations.
     */
    protected function loadDefaultConfigurations(): void
    {
        $this->set('app', [
            'name' => env('APP_NAME', 'Viser Framework'),
            'env' => env('APP_ENV', 'production'),
            'debug' => env('APP_DEBUG', false),
            'url' => env('APP_URL', 'http://localhost'),
            'timezone' => env('APP_TIMEZONE', 'UTC'),
            'locale' => env('APP_LOCALE', 'en'),
            'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
            'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),
            'key' => env('APP_KEY'),
            'cipher' => 'AES-256-CBC',
        ]);

        $this->set('database', [
            'default' => env('DB_CONNECTION', 'mysql'),
            'connections' => [
                'sqlite' => [
                    'driver' => 'sqlite',
                    'url' => env('DATABASE_URL'),
                    'database' => env('DB_DATABASE', database_path('database.sqlite')),
                    'prefix' => '',
                    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
                ],
                'mysql' => [
                    'driver' => 'mysql',
                    'url' => env('DATABASE_URL'),
                    'host' => env('DB_HOST', '127.0.0.1'),
                    'port' => env('DB_PORT', '3306'),
                    'database' => env('DB_DATABASE', 'forge'),
                    'username' => env('DB_USERNAME', 'forge'),
                    'password' => env('DB_PASSWORD', ''),
                    'unix_socket' => env('DB_SOCKET', ''),
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'strict' => true,
                    'engine' => null,
                    'options' => extension_loaded('pdo_mysql') ? array_filter([
                        \PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
                    ]) : [],
                ],
                'pgsql' => [
                    'driver' => 'pgsql',
                    'url' => env('DATABASE_URL'),
                    'host' => env('DB_HOST', '127.0.0.1'),
                    'port' => env('DB_PORT', '5432'),
                    'database' => env('DB_DATABASE', 'forge'),
                    'username' => env('DB_USERNAME', 'forge'),
                    'password' => env('DB_PASSWORD', ''),
                    'charset' => 'utf8',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'search_path' => 'public',
                    'sslmode' => 'prefer',
                ],
                'sqlsrv' => [
                    'driver' => 'sqlsrv',
                    'url' => env('DATABASE_URL'),
                    'host' => env('DB_HOST', 'localhost'),
                    'port' => env('DB_PORT', '1433'),
                    'database' => env('DB_DATABASE', 'forge'),
                    'username' => env('DB_USERNAME', 'forge'),
                    'password' => env('DB_PASSWORD', ''),
                    'charset' => 'utf8',
                    'prefix' => '',
                    'prefix_indexes' => true,
                ],
            ],
            'migrations' => 'migrations',
            'redis' => [
                'client' => env('REDIS_CLIENT', 'phpredis'),
                'options' => [
                    'cluster' => env('REDIS_CLUSTER', 'redis'),
                    'prefix' => env('REDIS_PREFIX', str_slug(env('APP_NAME', 'viser'), '_').'_database_'),
                ],
                'default' => [
                    'url' => env('REDIS_URL'),
                    'host' => env('REDIS_HOST', '127.0.0.1'),
                    'password' => env('REDIS_PASSWORD'),
                    'port' => env('REDIS_PORT', '6379'),
                    'database' => env('REDIS_DB', '0'),
                ],
                'cache' => [
                    'url' => env('REDIS_URL'),
                    'host' => env('REDIS_HOST', '127.0.0.1'),
                    'password' => env('REDIS_PASSWORD'),
                    'port' => env('REDIS_PORT', '6379'),
                    'database' => env('REDIS_CACHE_DB', '1'),
                ],
            ],
        ]);

        $this->set('session', [
            'driver' => env('SESSION_DRIVER', 'file'),
            'lifetime' => env('SESSION_LIFETIME', 120),
            'expire_on_close' => false,
            'encrypt' => false,
            'files' => storage_path('framework/sessions'),
            'connection' => env('SESSION_CONNECTION'),
            'table' => 'sessions',
            'store' => env('SESSION_STORE'),
            'lottery' => [2, 100],
            'cookie' => env('SESSION_COOKIE', str_slug(env('APP_NAME', 'viser'), '_').'_session'),
            'path' => '/',
            'domain' => env('SESSION_DOMAIN'),
            'secure' => env('SESSION_SECURE_COOKIE'),
            'http_only' => true,
            'same_site' => 'lax',
        ]);

        $this->set('cache', [
            'default' => env('CACHE_DRIVER', 'file'),
            'stores' => [
                'array' => [
                    'driver' => 'array',
                    'serialize' => false,
                ],
                'database' => [
                    'driver' => 'database',
                    'table' => 'cache',
                    'connection' => null,
                    'lock_connection' => null,
                ],
                'file' => [
                    'driver' => 'file',
                    'path' => storage_path('framework/cache/data'),
                ],
                'memcached' => [
                    'driver' => 'memcached',
                    'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
                    'sasl' => [
                        env('MEMCACHED_USERNAME'),
                        env('MEMCACHED_PASSWORD'),
                    ],
                    'options' => [
                        // Memcached::OPT_CONNECT_TIMEOUT => 2000,
                    ],
                    'servers' => [
                        [
                            'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                            'port' => env('MEMCACHED_PORT', 11211),
                            'weight' => 100,
                        ],
                    ],
                ],
                'redis' => [
                    'driver' => 'redis',
                    'connection' => 'cache',
                    'lock_connection' => 'default',
                ],
                'dynamodb' => [
                    'driver' => 'dynamodb',
                    'key' => env('AWS_ACCESS_KEY_ID'),
                    'secret' => env('AWS_SECRET_ACCESS_KEY'),
                    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
                    'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
                    'endpoint' => env('DYNAMODB_ENDPOINT'),
                ],
                'octane' => [
                    'driver' => 'octane',
                ],
            ],
            'prefix' => env('CACHE_PREFIX', str_slug(env('APP_NAME', 'viser'), '_').'_cache_'),
        ]);

        $this->set('logging', [
            'default' => env('LOG_CHANNEL', 'stack'),
            'deprecations' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
            'channels' => [
                'stack' => [
                    'driver' => 'stack',
                    'channels' => ['single'],
                    'ignore_exceptions' => false,
                ],
                'single' => [
                    'driver' => 'single',
                    'path' => storage_path('logs/viser.log'),
                    'level' => env('LOG_LEVEL', 'debug'),
                ],
                'daily' => [
                    'driver' => 'daily',
                    'path' => storage_path('logs/viser.log'),
                    'level' => env('LOG_LEVEL', 'debug'),
                    'days' => 14,
                ],
                'slack' => [
                    'driver' => 'slack',
                    'url' => env('LOG_SLACK_WEBHOOK_URL'),
                    'username' => 'Viser Log',
                    'emoji' => ':boom:',
                    'level' => env('LOG_LEVEL', 'critical'),
                ],
                'papertrail' => [
                    'driver' => 'monolog',
                    'level' => env('LOG_LEVEL', 'debug'),
                    'handler' => env('LOG_PAPERTRAIL_HANDLER', \Monolog\Handler\SyslogUdpHandler::class),
                    'handler_with' => [
                        'host' => env('PAPERTRAIL_URL'),
                        'port' => env('PAPERTRAIL_PORT'),
                        'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
                    ],
                ],
                'stderr' => [
                    'driver' => 'monolog',
                    'level' => env('LOG_LEVEL', 'debug'),
                    'handler' => \Monolog\Handler\StreamHandler::class,
                    'formatter' => env('LOG_STDERR_FORMATTER'),
                    'with' => [
                        'stream' => 'php://stderr',
                    ],
                ],
                'syslog' => [
                    'driver' => 'syslog',
                    'level' => env('LOG_LEVEL', 'debug'),
                ],
                'errorlog' => [
                    'driver' => 'errorlog',
                    'level' => env('LOG_LEVEL', 'debug'),
                ],
                'null' => [
                    'driver' => 'monolog',
                    'handler' => \Monolog\Handler\NullHandler::class,
                ],
                'emergency' => [
                    'path' => storage_path('logs/viser.log'),
                ],
            ],
        ]);
    }
}