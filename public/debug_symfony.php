<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Debug Symfony Routing ===\n";

// Verificar se o autoloader está funcionando
require_once __DIR__ . '/../vendor/autoload.php';

echo "Autoloader carregado com sucesso!\n";

// Verificar se a classe Symfony Route existe
try {
    $class = new ReflectionClass('Symfony\Component\Routing\Route');
    echo "Classe Symfony\\Component\\Routing\\Route encontrada!\n";
    echo "Arquivo: " . $class->getFileName() . "\n";
} catch (Exception $e) {
    echo "ERRO: Classe Symfony\\Component\\Routing\\Route não encontrada: " . $e->getMessage() . "\n";
}

// Verificar se nossa classe Route existe
try {
    $class = new ReflectionClass('Viser\Http\Route');
    echo "Classe Viser\\Http\\Route encontrada!\n";
    echo "Arquivo: " . $class->getFileName() . "\n";
} catch (Exception $e) {
    echo "ERRO: Classe Viser\\Http\\Route não encontrada: " . $e->getMessage() . "\n";
}

echo "=== Fim do Debug ===\n";