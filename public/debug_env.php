<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Environment Debug Test\n";

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "Autoloader OK\n";
    
    echo "Testing .env loading...\n";
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo ".env loaded successfully!\n";
    
    echo "Testing Application with .env...\n";
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "Application created successfully!\n";
    
    echo "Testing Request capture...\n";
    $request = \Viser\Http\Request::capture();
    echo "Request captured: " . $request->getMethod() . " " . $request->getPathInfo() . "\n";
    
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}

echo "Test complete.\n";