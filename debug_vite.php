<?php

require_once __DIR__ . '/vendor/autoload.php';

use Viser\Application;

try {
    $app = new Application(__DIR__);
    
    // Simulate a GET request to /@vite/client
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/@vite/client';
    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['SERVER_NAME'] = 'localhost';
    $_SERVER['SERVER_PORT'] = '8000';
    $_SERVER['HTTPS'] = '';
    
    echo "Testing route: /@vite/client\n";
    echo "Request method: " . $_SERVER['REQUEST_METHOD'] . "\n";
    echo "Request URI: " . $_SERVER['REQUEST_URI'] . "\n\n";
    
    $request = \Viser\Http\Request::capture();
    $response = $app->handle($request);
    
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response content: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}