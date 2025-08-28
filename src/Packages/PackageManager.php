<?php

namespace Viser\Packages;

use Viser\Application;

/**
 * Manages packages and modules for the application.
 */
class PackageManager
{
    /**
     * The application instance.
     */
    protected Application $app;

    /**
     * Registered packages.
     */
    protected array $packages = [];

    /**
     * Loaded package instances.
     */
    protected array $loadedPackages = [];

    /**
     * Package metadata.
     */
    protected array $packageMetadata = [];

    /**
     * Create a new package manager instance.
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Bootstrap the package manager.
     */
    public function bootstrap(): void
    {
        $this->loadPackages();
        $this->registerPackages();
    }

    /**
     * Register a package.
     */
    public function register(string $packageClass): void
    {
        if (!in_array($packageClass, $this->packages)) {
            $this->packages[] = $packageClass;
        }
    }

    /**
     * Load packages from configuration.
     */
    protected function loadPackages(): void
    {
        $packagesPath = $this->app ? $this->app->basePath('config/packages.php') : null;
        
        if ($packagesPath && file_exists($packagesPath)) {
            $packages = require $packagesPath;
            
            if (is_array($packages)) {
                foreach ($packages as $package) {
                    $this->register($package);
                }
            }
        }
    }

    /**
     * Register all packages.
     */
    protected function registerPackages(): void
    {
        foreach ($this->packages as $packageClass) {
            if (!in_array($packageClass, $this->loadedPackages)) {
                $this->loadPackage($packageClass);
                $this->loadedPackages[] = $packageClass;
            }
        }
    }

    /**
     * Load a specific package.
     */
    protected function loadPackage(string $packageClass): void
    {
        if (!class_exists($packageClass)) {
            throw new \InvalidArgumentException("Package class {$packageClass} does not exist");
        }

        $package = new $packageClass($this->app);
        
        if (!$package instanceof PackageInterface) {
            throw new \InvalidArgumentException("Package {$packageClass} must implement PackageInterface");
        }

        // Check if package is enabled
        if (!$package->isEnabled()) {
            return;
        }

        // Check dependencies
        $this->checkDependencies($package);

        // Store package metadata
        $this->packageMetadata[$packageClass] = [
            'name' => $package->getName(),
            'version' => $package->getVersion(),
            'description' => $package->getDescription(),
            'dependencies' => $package->getDependencies(),
            'instance' => $package
        ];

        // Register the package
        $package->register();
        
        // Boot the package
        $package->boot();
    }

    /**
     * Get all registered packages.
     */
    public function getPackages(): array
    {
        return $this->packages;
    }

    /**
     * Get all loaded packages.
     */
    public function getLoadedPackages(): array
    {
        return $this->loadedPackages;
    }

    /**
     * Check if a package is loaded.
     */
    public function isLoaded(string $packageClass): bool
    {
        return in_array($packageClass, $this->loadedPackages);
    }

    /**
     * Unload a package.
     */
    public function unload(string $packageClass): void
    {
        $this->packages = array_filter($this->packages, function($package) use ($packageClass) {
            return $package !== $packageClass;
        });
        
        $this->loadedPackages = array_filter($this->loadedPackages, function($package) use ($packageClass) {
            return $package !== $packageClass;
        });

        unset($this->packageMetadata[$packageClass]);
    }

    /**
     * Check package dependencies.
     */
    protected function checkDependencies(PackageInterface $package): void
    {
        $dependencies = $package->getDependencies();
        
        foreach ($dependencies as $dependency) {
            if (!$this->isLoaded($dependency)) {
                throw new \RuntimeException(
                    "Package {$package->getName()} requires {$dependency} but it is not loaded"
                );
            }
        }
    }

    /**
     * Get package metadata.
     */
    public function getPackageMetadata(string $packageClass = null): array
    {
        if ($packageClass === null) {
            return $this->packageMetadata;
        }

        return $this->packageMetadata[$packageClass] ?? [];
    }

    /**
     * Get package instance.
     */
    public function getPackageInstance(string $packageClass): ?PackageInterface
    {
        return $this->packageMetadata[$packageClass]['instance'] ?? null;
    }

    /**
     * Enable a package.
     */
    public function enablePackage(string $packageClass): void
    {
        $instance = $this->getPackageInstance($packageClass);
        
        if ($instance) {
            $instance->enable();
        }
    }

    /**
     * Disable a package.
     */
    public function disablePackage(string $packageClass): void
    {
        $instance = $this->getPackageInstance($packageClass);
        
        if ($instance) {
            $instance->disable();
        }
    }

    /**
     * Get all package information.
     */
    public function getAllPackageInfo(): array
    {
        $info = [];
        
        foreach ($this->packageMetadata as $class => $metadata) {
            $info[] = [
                'class' => $class,
                'name' => $metadata['name'],
                'version' => $metadata['version'],
                'description' => $metadata['description'],
                'dependencies' => $metadata['dependencies'],
                'enabled' => $metadata['instance']->isEnabled()
            ];
        }
        
        return $info;
    }
}