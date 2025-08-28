<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Handle Debug Test\n";

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "Autoloader OK\n";
    
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo ".env loaded OK\n";
    
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "Application created OK\n";
    
    $request = \Viser\Http\Request::capture();
    echo "Request captured OK: " . $request->getMethod() . " " . $request->getPathInfo() . "\n";
    
    echo "About to call handle method...\n";
    $response = $app->handle($request);
    echo "Handle method completed successfully!\n";
    
    echo "Response type: " . get_class($response) . "\n";
    
    echo "About to send response...\n";
    $response->send();
    echo "Response sent successfully!\n";
    
} catch (Exception $e) {
    echo "\nEXCEPTION CAUGHT:\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "\nERROR CAUGHT:\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\nHandle debug complete.\n";