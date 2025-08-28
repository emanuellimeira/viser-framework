<?php

// Debug do HomeController
require_once __DIR__ . '/../vendor/autoload.php';

echo "<h1>HomeController Debug Test</h1>";

try {
    // Carregar o ambiente
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";

    // Instanciar o HomeController
    $controller = new \App\Controllers\HomeController();
    echo "<p>✓ HomeController instantiated</p>";

    // Testar o método index
    echo "<p>Testing index method...</p>";
    
    // Criar um objeto Request mock
    $request = new \Viser\Http\Request();
    $response = $controller->index($request);
    echo "<p>✓ Index method executed</p>";

    // Verificar o tipo de resposta
    echo "<p>Response type: " . get_class($response) . "</p>";

    // Verificar o conteúdo da resposta
    if (method_exists($response, 'getContent')) {
        $content = $response->getContent();
        echo "<p>Response content length: " . strlen($content) . "</p>";
        echo "<p>Response content preview: " . htmlspecialchars(substr($content, 0, 200)) . "...</p>";
    }

    echo "<p>✓ All tests passed!</p>";

} catch (Exception $e) {
    echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>File: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}