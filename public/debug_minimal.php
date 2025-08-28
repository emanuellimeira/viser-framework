<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Minimal Debug Test\n";

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "Autoloader OK\n";
    
    echo "Testing Application class instantiation...\n";
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "Application created successfully!\n";
    
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
} catch (Error $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "Test complete.\n";