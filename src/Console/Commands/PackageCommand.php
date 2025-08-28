<?php

namespace Viser\Console\Commands;

use Viser\Application;
use Viser\Packages\PackageManager;

/**
 * Package management command.
 */
class PackageCommand
{
    /**
     * The application instance.
     */
    protected Application $app;

    /**
     * The package manager instance.
     */
    protected PackageManager $packageManager;

    /**
     * Create a new command instance.
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->packageManager = $app['packages'];
    }

    /**
     * Execute the command.
     */
    public function handle(array $args = []): void
    {
        $action = $args[0] ?? 'list';

        switch ($action) {
            case 'list':
                $this->listPackages();
                break;
            case 'info':
                $this->showPackageInfo($args[1] ?? null);
                break;
            case 'enable':
                $this->enablePackage($args[1] ?? null);
                break;
            case 'disable':
                $this->disablePackage($args[1] ?? null);
                break;
            case 'create':
                $this->createPackage($args[1] ?? null);
                break;
            default:
                $this->showHelp();
        }
    }

    /**
     * List all packages.
     */
    protected function listPackages(): void
    {
        $packages = $this->packageManager->getAllPackageInfo();

        if (empty($packages)) {
            echo "No packages found.\n";
            return;
        }

        echo "Registered Packages:\n";
        echo str_repeat('-', 80) . "\n";
        printf("%-20s %-10s %-10s %s\n", 'Name', 'Version', 'Status', 'Description');
        echo str_repeat('-', 80) . "\n";

        foreach ($packages as $package) {
            $status = $package['enabled'] ? 'Enabled' : 'Disabled';
            printf(
                "%-20s %-10s %-10s %s\n",
                $package['name'],
                $package['version'],
                $status,
                $package['description']
            );
        }
    }

    /**
     * Show package information.
     */
    protected function showPackageInfo(?string $packageName): void
    {
        if (!$packageName) {
            echo "Please specify a package name.\n";
            return;
        }

        $packages = $this->packageManager->getAllPackageInfo();
        $package = null;

        foreach ($packages as $pkg) {
            if ($pkg['name'] === $packageName) {
                $package = $pkg;
                break;
            }
        }

        if (!$package) {
            echo "Package '{$packageName}' not found.\n";
            return;
        }

        echo "Package Information:\n";
        echo str_repeat('-', 40) . "\n";
        echo "Name: {$package['name']}\n";
        echo "Version: {$package['version']}\n";
        echo "Description: {$package['description']}\n";
        echo "Status: " . ($package['enabled'] ? 'Enabled' : 'Disabled') . "\n";
        echo "Class: {$package['class']}\n";
        
        if (!empty($package['dependencies'])) {
            echo "Dependencies: " . implode(', ', $package['dependencies']) . "\n";
        } else {
            echo "Dependencies: None\n";
        }
    }

    /**
     * Enable a package.
     */
    protected function enablePackage(?string $packageName): void
    {
        if (!$packageName) {
            echo "Please specify a package name.\n";
            return;
        }

        $packages = $this->packageManager->getAllPackageInfo();
        $packageClass = null;

        foreach ($packages as $pkg) {
            if ($pkg['name'] === $packageName) {
                $packageClass = $pkg['class'];
                break;
            }
        }

        if (!$packageClass) {
            echo "Package '{$packageName}' not found.\n";
            return;
        }

        $this->packageManager->enablePackage($packageClass);
        echo "Package '{$packageName}' enabled successfully.\n";
    }

    /**
     * Disable a package.
     */
    protected function disablePackage(?string $packageName): void
    {
        if (!$packageName) {
            echo "Please specify a package name.\n";
            return;
        }

        $packages = $this->packageManager->getAllPackageInfo();
        $packageClass = null;

        foreach ($packages as $pkg) {
            if ($pkg['name'] === $packageName) {
                $packageClass = $pkg['class'];
                break;
            }
        }

        if (!$packageClass) {
            echo "Package '{$packageName}' not found.\n";
            return;
        }

        $this->packageManager->disablePackage($packageClass);
        echo "Package '{$packageName}' disabled successfully.\n";
    }

    /**
     * Create a new package.
     */
    protected function createPackage(?string $packageName): void
    {
        if (!$packageName) {
            echo "Please specify a package name.\n";
            return;
        }

        $packageClass = ucfirst($packageName) . 'Package';
        $packagePath = $this->app->basePath("src/Packages/{$packageClass}.php");

        if (file_exists($packagePath)) {
            echo "Package '{$packageName}' already exists.\n";
            return;
        }

        $template = $this->getPackageTemplate($packageName, $packageClass);
        
        if (!is_dir(dirname($packagePath))) {
            mkdir(dirname($packagePath), 0755, true);
        }

        file_put_contents($packagePath, $template);
        echo "Package '{$packageName}' created successfully at {$packagePath}\n";
    }

    /**
     * Get package template.
     */
    protected function getPackageTemplate(string $packageName, string $packageClass): string
    {
        return <<<PHP
<?php

namespace Viser\Packages;

use Viser\Packages\AbstractPackage;

/**
 * {$packageClass} - Auto-generated package.
 */
class {$packageClass} extends AbstractPackage
{
    /**
     * Get the package name.
     */
    public function getName(): string
    {
        return '{$packageName}';
    }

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
        return 'A custom package for {$packageName} functionality';
    }

    /**
     * Register the package services.
     */
    public function register(): void
    {
        // Register your services here
    }

    /**
     * Boot the package services.
     */
    public function boot(): void
    {
        // Boot your services here
    }
}
PHP;
    }

    /**
     * Show help information.
     */
    protected function showHelp(): void
    {
        echo "Package Management Commands:\n";
        echo "  list                 List all packages\n";
        echo "  info <package>       Show package information\n";
        echo "  enable <package>     Enable a package\n";
        echo "  disable <package>    Disable a package\n";
        echo "  create <package>     Create a new package\n";
        echo "  help                 Show this help message\n";
    }
}