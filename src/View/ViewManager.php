<?php

namespace Viser\View;

use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Events\Dispatcher;

class ViewManager
{
    protected Factory $factory;
    protected string $viewPath;
    protected string $cachePath;

    public function __construct(string $viewPath = null, string $cachePath = null)
    {
        $this->viewPath = $viewPath ?: dirname(__DIR__, 2) . '/app/Views';
        $this->cachePath = $cachePath ?: dirname(__DIR__, 2) . '/storage/cache/views';
        
        $this->setupViewFactory();
    }

    protected function setupViewFactory(): void
    {
        // Create necessary directories
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }

        $filesystem = new Filesystem();
        $dispatcher = new Dispatcher();

        // Setup view finder
        $finder = new FileViewFinder($filesystem, [$this->viewPath]);

        // Setup engine resolver
        $resolver = new EngineResolver();
        
        // Register Blade engine
        $resolver->register('blade', function () use ($filesystem) {
            $compiler = new BladeCompiler($filesystem, $this->cachePath);
            return new CompilerEngine($compiler, $filesystem);
        });
        
        // Register PHP engine
        $resolver->register('php', function () use ($filesystem) {
            return new PhpEngine($filesystem);
        });

        // Create view factory
        $this->factory = new Factory($resolver, $finder, $dispatcher);
        
        // Add file extensions
        $finder->addExtension('blade.php');
        $finder->addExtension('php');
    }

    public function make(string $view, array $data = []): \Illuminate\Contracts\View\View
    {
        return $this->factory->make($view, $data);
    }

    public function render(string $view, array $data = []): string
    {
        return $this->make($view, $data)->render();
    }

    public function exists(string $view): bool
    {
        return $this->factory->exists($view);
    }

    public function share(string|array $key, mixed $value = null): void
    {
        $this->factory->share($key, $value);
    }

    public function getFactory(): Factory
    {
        return $this->factory;
    }
}