<?php

// Debug script to test HomeController specifically
try {
    echo "<h1>HomeController Debug Test</h1>";
    
    // Test autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "<p>✓ Autoloader loaded</p>";
    
    // Test environment
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";
    
    // Test HomeController class loading
    echo "<p>Testing HomeController class loading...</p>";
    
    if (class_exists('App\Controllers\HomeController')) {
        echo "<p>✓ HomeController class exists</p>";
    } else {
        echo "<p>✗ HomeController class not found</p>";
    }
    
    if (class_exists('App\Controllers\Controller')) {
        echo "<p>✓ Base Controller class exists</p>";
    } else {
        echo "<p>✗ Base Controller class not found</p>";
    }
    
    // Test instantiation
    try {
        $controller = new \App\Controllers\HomeController();
        echo "<p>✓ HomeController instantiated successfully</p>";
        
        // Test method existence
        if (method_exists($controller, 'index')) {
            echo "<p>✓ index method exists</p>";
        } else {
            echo "<p>✗ index method not found</p>";
        }
        
    } catch (Exception $e) {
        echo "<p>✗ Error instantiating HomeController: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<p><strong>Controller tests completed!</strong></p>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
} catch (Error $e) {
    echo "<h2>Fatal Error:</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
}