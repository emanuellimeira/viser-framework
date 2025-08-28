<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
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
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>ERRO: " . $e->getMessage() . "</p>";
    echo "<p>Arquivo: " . $e->getFile() . "</p>";
    echo "<p>Linha: " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . $e->getTraceAsString() . "</pre></details>";
} catch (Error $e) {
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>ERRO FATAL: " . $e->getMessage() . "</p>";
    echo "<p>Arquivo: " . $e->getFile() . "</p>";
    echo "<p>Linha: " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . $e->getTraceAsString() . "</pre></details>";
}
?>