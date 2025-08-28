<?php

namespace Viser\Packages;

use Viser\Application;

/**
 * Abstract base class for packages.
 */
abstract class AbstractPackage implements PackageInterface
{
    /**
     * The application instance.
     */
    protected Application $app;

    /**
     * Package configuration.
     */
    protected array $config = [];

    /**
     * Package enabled status.
     */
    protected bool $enabled = true;

    /**
     * Create a new package instance.
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->loadConfig();
    }

    /**
     * Register the package services.
     */
    public function register(): void
    {
        // Override in child classes
    }

    /**
     * Boot the package services.
     */
    public function boot(): void
    {
        // Override in child classes
    }

    /**
     * Get the package name.
     */
    abstract public function getName(): string;

    /**
     * Get the package version.
     */
    public function getVersion(): string
    {
        return '1.0.0';
    }

    /**
     * Get the package description.
     */
    public function getDescription(): string
    {
        return 'A Viser Framework package';
    }

    /**
     * Get package dependencies.
     */
    public function getDependencies(): array
    {
        return [];
    }

    /**
     * Check if the package is enabled.
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Enable the package.
     */
    public function enable(): void
    {
        $this->enabled = true;
    }

    /**
     * Disable the package.
     */
    public function disable(): void
    {
        $this->enabled = false;
    }

    /**
     * Get package configuration.
     */
    public function getConfig(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->config;
        }

        return $this->config[$key] ?? $default;
    }

    /**
     * Set package configuration.
     */
    public function setConfig(string $key, $value): void
    {
        $this->config[$key] = $value;
    }

    /**
     * Load package configuration.
     */
    protected function loadConfig(): void
    {
        $configPath = $this->getConfigPath();
        
        if (file_exists($configPath)) {
            $this->config = require $configPath;
        }
    }

    /**
     * Get the package configuration file path.
     */
    protected function getConfigPath(): string
    {
        $packageName = strtolower($this->getName());
        return $this->app->basePath("config/packages/{$packageName}.php");
    }

    /**
     * Register routes for the package.
     */
    protected function registerRoutes(string $routesPath): void
    {
        if (file_exists($routesPath)) {
            require $routesPath;
        }
    }

    /**
     * Register views for the package.
     */
    protected function registerViews(string $viewsPath, string $namespace = null): void
    {
        $namespace = $namespace ?: $this->getName();
        
        if (is_dir($viewsPath)) {
            // Register views with the view system when implemented
        }
    }

    /**
     * Publish package assets.
     */
    protected function publishAssets(string $sourcePath, string $destinationPath): void
    {
        if (is_dir($sourcePath)) {
            $this->copyDirectory($sourcePath, $destinationPath);
        }
    }

    /**
     * Copy a directory recursively.
     */
    protected function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $target = $destination . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
            
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0755, true);
                }
            } else {
                copy($item, $target);
            }
        }
    }
}