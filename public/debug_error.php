<?php

// Debug simples para capturar o erro
require_once __DIR__ . '/../vendor/autoload.php';

try {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    $app = new \Viser\Application(__DIR__ . '/..');

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['SERVER_NAME'] = 'localhost';
    $_SERVER['SERVER_PORT'] = '8000';
    $_SERVER['HTTPS'] = '';
    
    $request = \Viser\Http\Request::capture();
    $response = $app->handle($request);
    
    // Mostrar apenas o conteúdo da resposta de erro
    echo $response->getContent();

} catch (Exception $e) {
    echo "<h1>Exception Caught</h1>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>File: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
}