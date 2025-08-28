<?php

/*
|--------------------------------------------------------------------------
| Viser Framework - Entry Point
|--------------------------------------------------------------------------
|
| This file is the entry point for all requests to your Viser Framework
| application. It loads the framework and handles the incoming request.
|
*/

try {
    // Define the start time for performance monitoring
    define('VISER_START', microtime(true));

    // Register the Composer autoloader
    require_once __DIR__ . '/../vendor/autoload.php';

    // Load environment variables
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    // Create the application instance
    $app = new \Viser\Application(__DIR__ . '/..');

    // Capture the incoming request
    $request = \Viser\Http\Request::capture();

    // Handle the request and get the response
    $response = $app->handle($request);

    // Send the response to the browser
    $response->send();

    // Terminate the application
    $app->terminate($request, $response);

} catch (Exception $e) {
    http_response_code(500);
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>ERRO: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Arquivo: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Linha: " . $e->getLine() . "</p>";
    if (env('APP_DEBUG', false)) {
        echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
    }
} catch (Error $e) {
    http_response_code(500);
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>ERRO FATAL: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Arquivo: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Linha: " . $e->getLine() . "</p>";
    if (env('APP_DEBUG', false)) {
        echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
    }
}