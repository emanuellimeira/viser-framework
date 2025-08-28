<?php

namespace Viser\Packages;

/**
 * Interface for all packages in the Viser Framework.
 */
interface PackageInterface
{
    /**
     * Register the package services.
     */
    public function register(): void;

    /**
     * Boot the package services.
     */
    public function boot(): void;

    /**
     * Get the package name.
     */
    public function getName(): string;

    /**
     * Get the package version.
     */
    public function getVersion(): string;

    /**
     * Get the package description.
     */
    public function getDescription(): string;

    /**
     * Get package dependencies.
     */
    public function getDependencies(): array;

    /**
     * Check if the package is enabled.
     */
    public function isEnabled(): bool;
}