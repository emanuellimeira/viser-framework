<?php

namespace Viser;

use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;
use Viser\Config\ConfigManager;
use Viser\Database\DatabaseManager;
use Viser\Http\Router;
use Viser\Http\Request;
use Viser\Http\Response;
use Viser\Packages\PackageManager;
use Viser\Security\SecurityManager;
use Viser\Middleware\MiddlewareManager;
use Viser\Middleware\MiddlewareInterface;

class Application extends Container
{
    /**
     * The Viser framework version.
     */
    const VERSION = '1.0.0';

    /**
     * The base path for the Viser installation.
     */
    protected string $basePath;

    /**
     * Indicates if the application has been bootstrapped before.
     */
    protected bool $hasBeenBootstrapped = false;

    /**
     * All of the registered service providers.
     */
    protected array $serviceProviders = [];

    /**
     * The names of the loaded service providers.
     */
    protected array $loadedProviders = [];

    /**
     * The middleware manager instance.
     */
    protected MiddlewareManager $middlewareManager;

    /**
     * Create a new Viser application instance.
     */
    public function __construct(?string $basePath = null)
    {
        if ($basePath) {
            $this->setBasePath($basePath);
        }

        $this->middlewareManager = new MiddlewareManager();
        
        $this->registerBaseBindings();
        $this->registerBaseServiceProviders();
        $this->registerCoreContainerAliases();
    }

    /**
     * Get the version number of the application.
     */
    public function version(): string
    {
        return static::VERSION;
    }

    /**
     * Set the base path for the application.
     */
    public function setBasePath(string $basePath): static
    {
        $this->basePath = rtrim($basePath, '\/');

        $this->bindPathsInContainer();

        return $this;
    }

    /**
     * Get the base path of the Viser installation.
     */
    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the path to the application "app" directory.
     */
    public function path(string $path = ''): string
    {
        return $this->basePath('app') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the path to the application configuration files.
     */
    public function configPath(string $path = ''): string
    {
        return $this->basePath('config') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the path to the storage directory.
     */
    public function storagePath(string $path = ''): string
    {
        return $this->basePath('storage') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the path to the public directory.
     */
    public function publicPath(string $path = ''): string
    {
        return $this->basePath('public') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Bootstrap the application for HTTP requests.
     */
    public function bootstrap(): void
    {
        if ($this->hasBeenBootstrapped) {
            return;
        }

        // Load environment variables
        $this->loadEnvironmentVariables();

        // Bootstrap configuration
        $this->make(ConfigManager::class)->bootstrap();

        // Bootstrap database connections
        $this->make(DatabaseManager::class)->bootstrap();

        // Bootstrap packages
        $this->make(PackageManager::class)->bootstrap();

        $this->hasBeenBootstrapped = true;
    }

    /**
     * Handle an incoming HTTP request.
     */
    public function handle(Request $request): Response
    {
        try {
            // Set the current request
            $this->instance('request', $request);
            
            $this->bootstrap();
            
            // Load routes if not already loaded
            $this->loadRoutes();
            
            // Process request through middleware pipeline
            $response = $this->middlewareManager->process($request, function (Request $request) {
                // Dispatch the request through the router
                return $this->make('router')->dispatch($request);
            });
            
            return $response;
        } catch (\Throwable $e) {
            return $this->handleException($e);
        }

        return $response;
    }

    /**
     * Terminate the application.
     */
    public function terminate(Request $request, Response $response): void
    {
        // Perform any cleanup tasks here
        // This method is called after the response has been sent
    }

    /**
     * Add middleware to the application.
     */
    public function addMiddleware(MiddlewareInterface $middleware): self
    {
        $this->middlewareManager->add($middleware);
        return $this;
    }

    /**
     * Get the middleware manager.
     */
    public function getMiddlewareManager(): MiddlewareManager
    {
        return $this->middlewareManager;
    }

    /**
     * Get the router instance.
     */
    public function getRouter(): Router
    {
        return $this->make('router');
    }

    /**
     * Handle an exception and return a response.
     */
    protected function handleException(\Throwable $e): Response
    {
        $response = new Response();
        $response->setStatusCode(500);
        $response->setContent('<h1>500 Internal Server Error</h1><p>' . $e->getMessage() . '</p>');
        return $response;
    }

    /**
     * Load application routes.
     */
    protected function loadRoutes(): void
    {
        static $loaded = false;
        
        if ($loaded) {
            return;
        }
        
        $router = $this->make('router');
        
        // Load web routes
        $webRoutesPath = $this->basePath . '/routes/web.php';
        if (file_exists($webRoutesPath)) {
            require $webRoutesPath;
        }
        
        // Load API routes
        $apiRoutesPath = $this->basePath . '/routes/api.php';
        if (file_exists($apiRoutesPath)) {
            $router->group(['prefix' => 'api'], function () use ($apiRoutesPath) {
                require $apiRoutesPath;
            });
        }
        
        $loaded = true;
    }

    /**
     * Register a service provider with the application.
     */
    public function register(ServiceProvider|string $provider, bool $force = false): ServiceProvider
    {
        if (($registered = $this->getProvider($provider)) && !$force) {
            return $registered;
        }

        if (is_string($provider)) {
            $provider = $this->resolveProvider($provider);
        }

        $provider->register();

        // Check if the service provider has bindings property and register them
        // Note: $bindings and $singletons are properties of the service provider, not this Application class
        if (property_exists($provider, 'bindings')) {
            foreach ($provider->bindings as $key => $value) {
                $this->bind($key, $value);
            }
        }

        // Check if the service provider has singletons property and register them
        if (property_exists($provider, 'singletons')) {
            foreach ($provider->singletons as $key => $value) {
                $this->singleton($key, $value);
            }
        }

        $this->markAsRegistered($provider);

        if ($this->hasBeenBootstrapped) {
            $this->bootProvider($provider);
        }

        return $provider;
    }

    /**
     * Register the basic bindings into the container.
     */
    protected function registerBaseBindings(): void
    {
        static::setInstance($this);

        $this->instance('app', $this);
        $this->instance(Container::class, $this);
    }

    /**
     * Register all of the base service providers.
     */
    protected function registerBaseServiceProviders(): void
    {
        $this->register(new \Viser\Providers\ConfigServiceProvider($this));
        $this->register(new \Viser\Providers\DatabaseServiceProvider($this));
        $this->register(new \Viser\Providers\SecurityServiceProvider($this));
        $this->register(new \Viser\Providers\RouteServiceProvider($this));
        $this->register(new \Viser\Providers\PackageServiceProvider($this));
        $this->register(new \Viser\Providers\MiddlewareServiceProvider($this));
    }

    /**
     * Register the core class aliases in the container.
     */
    protected function registerCoreContainerAliases(): void
    {
        foreach ([
            'app' => [self::class, Container::class],
            'config' => [ConfigManager::class],
            'db' => [DatabaseManager::class],
            'router' => [Router::class],
            'packages' => [PackageManager::class],
        ] as $key => $aliases) {
            foreach ($aliases as $alias) {
                $this->alias($key, $alias);
            }
        }
    }

    /**
     * Bind all of the application paths in the container.
     */
    protected function bindPathsInContainer(): void
    {
        $this->instance('path', $this->path());
        $this->instance('path.base', $this->basePath());
        $this->instance('path.config', $this->configPath());
        $this->instance('path.storage', $this->storagePath());
        $this->instance('path.public', $this->publicPath());
    }

    /**
     * Load the environment file for the application.
     */
    protected function loadEnvironmentVariables(): void
    {
        if (file_exists($this->basePath('.env'))) {
            $dotenv = \Dotenv\Dotenv::createImmutable($this->basePath());
            $dotenv->load();
        }
    }

    /**
     * Get the registered service provider instance if it exists.
     */
    public function getProvider(ServiceProvider|string $provider): ?ServiceProvider
    {
        return array_values($this->getProviders($provider))[0] ?? null;
    }

    /**
     * Get the registered service provider instances if any exist.
     */
    public function getProviders(ServiceProvider|string $provider): array
    {
        $name = is_string($provider) ? $provider : get_class($provider);

        return array_filter($this->serviceProviders, fn ($p) => $p instanceof $name);
    }

    /**
     * Resolve a service provider instance from the class name.
     */
    public function resolveProvider(string $provider): ServiceProvider
    {
        return new $provider($this);
    }

    /**
     * Mark the given provider as registered.
     */
    protected function markAsRegistered(ServiceProvider $provider): void
    {
        $this->serviceProviders[] = $provider;
        $this->loadedProviders[get_class($provider)] = true;
    }

    /**
     * Boot the given service provider.
     */
    protected function bootProvider(ServiceProvider $provider): void
    {
        if (method_exists($provider, 'boot')) {
            $this->call([$provider, 'boot']);
        }
    }
}