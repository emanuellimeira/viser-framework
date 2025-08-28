<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {
    echo "Testing Application initialization...\n";
    
    // Load environment variables
    if (file_exists(__DIR__ . '/../.env')) {
        $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
    echo "Environment loaded\n";
    
    // Create application
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "Application created\n";
    
    // Get router
    $router = $app->getRouter();
    echo "Router obtained\n";
    
    // Load routes
    require_once __DIR__ . '/../routes/web.php';
    echo "Routes loaded\n";
    
    // Create request
    $request = \Viser\Http\Request::createFromGlobals();
 // Handle the request
    echo "Request created: " . $request->getMethod() . " " . $request->path() . "\n";
    
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    try {
        $response = $app->handle($request);
        echo "Request handled successfully\n";
    } catch (Exception $handleException) {
        echo "Exception during request handling: " . $handleException->getMessage() . "\n";
        echo "Stack trace: " . $handleException->getTraceAsString() . "\n";
        throw $handleException;
    }
    
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response content length: " . strlen($response->getContent()) . "\n";
    
    if ($response->getStatusCode() >= 400) {
        echo "Error response content: " . $response->getContent() . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
} catch (Error $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
}