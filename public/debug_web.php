<?php

// Debug script to simulate exactly what index.php does
try {
    echo "<h1>Web Environment Debug Test</h1>";
    
    // Define the start time for performance monitoring
    define('VISER_START', microtime(true));
    echo "<p>✓ Start time defined</p>";

    // Register the Composer autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "<p>✓ Autoloader loaded</p>";

    // Load environment variables
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";

    // Create the application instance
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "<p>✓ Application created</p>";

    // Capture the incoming request
    $request = \Viser\Http\Request::capture();
    echo "<p>✓ Request captured: " . $request->getMethod() . " " . $request->path() . "</p>";

    // Enable detailed error reporting
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    echo "<p>✓ Error reporting enabled</p>";

    // Handle the request and get the response
    echo "<p>Attempting to handle request...</p>";
    
    try {
        $response = $app->handle($request);
        echo "<p>✓ Request handled successfully</p>";
        echo "<p>Response status: " . $response->getStatusCode() . "</p>";
        echo "<p>Response content length: " . strlen($response->getContent()) . "</p>";
        
        if ($response->getStatusCode() >= 400) {
            echo "<p><strong>Error response content:</strong></p>";
            echo "<pre>" . htmlspecialchars($response->getContent()) . "</pre>";
        } else {
            echo "<p><strong>Success response content:</strong></p>";
            echo "<pre>" . htmlspecialchars(substr($response->getContent(), 0, 500)) . "...</pre>";
        }
        
    } catch (Exception $handleException) {
        echo "<p>✗ Exception during request handling:</p>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($handleException->getMessage()) . "</p>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($handleException->getFile()) . "</p>";
        echo "<p><strong>Line:</strong> " . $handleException->getLine() . "</p>";
        echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($handleException->getTraceAsString()) . "</pre></details>";
        throw $handleException;
    }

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