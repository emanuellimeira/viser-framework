<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Example service provider demonstrating the use of bindings and singletons properties.
 * This shows how the properties $bindings and $singletons are used in service providers.
 */
class ExampleServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array
     */
    public $bindings = [
        // Example: 'SomeInterface' => 'SomeImplementation',
    ];

    /**
     * All of the container singletons that should be registered.
     *
     * @var array
     */
    public $singletons = [
        // Example: 'SomeService' => 'SomeServiceImplementation',
    ];

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        // Manual bindings can be done here
        // The framework will automatically process $bindings and $singletons properties
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        //
    }
}