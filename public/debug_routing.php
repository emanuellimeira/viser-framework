<?php

// Debug do sistema de roteamento com captura de erros detalhada
require_once __DIR__ . '/../vendor/autoload.php';

echo "<h1>Routing Debug Test</h1>";

try {
    // Carregar o ambiente
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";

    // Criar a aplicação
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "<p>✓ Application created</p>";

    // Simular uma requisição para a rota principal
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['SERVER_NAME'] = 'localhost';
    $_SERVER['SERVER_PORT'] = '8000';
    $_SERVER['HTTPS'] = '';
    
    $request = \Viser\Http\Request::capture();
    echo "<p>✓ Request captured</p>";
    echo "<p>Request URI: " . htmlspecialchars($request->getUri()) . "</p>";
    echo "<p>Request Method: " . htmlspecialchars($request->getMethod()) . "</p>";

    // Processar a requisição com captura de erro
    echo "<p>Processing request...</p>";
    
    // Habilitar captura de erros
    set_error_handler(function($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    
    $response = $app->handle($request);
    echo "<p>✓ Request processed</p>";

    // Verificar a resposta
    echo "<p>Response type: " . get_class($response) . "</p>";
    echo "<p>Response status: " . $response->getStatusCode() . "</p>";
    
    if (method_exists($response, 'getContent')) {
        $content = $response->getContent();
        echo "<p>Response content length: " . strlen($content) . "</p>";
        echo "<p>Response content preview: " . htmlspecialchars(substr($content, 0, 200)) . "...</p>";
        
        // Se o status for 500, mostrar o conteúdo completo
        if ($response->getStatusCode() == 500) {
            echo "<h2>Error Response Content:</h2>";
            echo "<pre>" . htmlspecialchars($content) . "</pre>";
        }
    }

    echo "<p>✓ All tests passed!</p>";

} catch (Exception $e) {
    echo "<p>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>File: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
} catch (Error $e) {
    echo "<p>❌ Fatal Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>File: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
}