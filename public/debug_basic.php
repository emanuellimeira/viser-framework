<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Basic Debug Test\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Current Directory: " . __DIR__ . "\n";
echo "Parent Directory: " . dirname(__DIR__) . "\n";

echo "\nChecking autoloader...\n";
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
echo "Autoload path: $autoloadPath\n";
echo "Autoload exists: " . (file_exists($autoloadPath) ? 'YES' : 'NO') . "\n";

if (file_exists($autoloadPath)) {
    echo "Loading autoloader...\n";
    require_once $autoloadPath;
    echo "Autoloader loaded successfully\n";
} else {
    echo "ERROR: Autoloader not found!\n";
    exit(1);
}

echo "\nChecking .env file...\n";
$envPath = __DIR__ . '/../.env';
echo ".env path: $envPath\n";
echo ".env exists: " . (file_exists($envPath) ? 'YES' : 'NO') . "\n";

echo "\nTesting basic class loading...\n";
try {
    echo "Testing Viser\\Application class...\n";
    if (class_exists('Viser\\Application')) {
        echo "✓ Viser\\Application class found\n";
    } else {
        echo "✗ Viser\\Application class NOT found\n";
    }
} catch (Exception $e) {
    echo "✗ Error checking Viser\\Application: " . $e->getMessage() . "\n";
}

echo "\nBasic debug complete.\n";