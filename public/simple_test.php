<?php

// Test básico sem usar o framework
echo "<h1>Teste Simples</h1>";
echo "<p>PHP está funcionando!</p>";
echo "<p>Data: " . date('Y-m-d H:i:s') . "</p>";

// Teste de autoloader
require_once __DIR__ . '/../vendor/autoload.php';
echo "<p>Autoloader carregado!</p>";

// Teste de .env
$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
echo "<p>Dotenv carregado!</p>";

// Teste de criação da aplicação
try {
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "<p>Aplicação criada com sucesso!</p>";
    
    // Teste de bootstrap
    $app->bootstrap();
    echo "<p>Bootstrap executado com sucesso!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>Arquivo: " . $e->getFile() . ":" . $e->getLine() . "</p>";
    echo "<pre style='color: red;'>" . $e->getTraceAsString() . "</pre>";
} catch (Error $e) {
    echo "<p style='color: red;'>Erro Fatal: " . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>Arquivo: " . $e->getFile() . ":" . $e->getLine() . "</p>";
    echo "<pre style='color: red;'>" . $e->getTraceAsString() . "</pre>";
}