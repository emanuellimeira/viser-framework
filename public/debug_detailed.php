<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== DETAILED DEBUG START ===\n";

try {
    echo "1. Loading autoloader...\n";
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "   ✓ Autoloader loaded\n";

    echo "2. Loading environment...\n";
    try {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();
        echo "   ✓ Environment loaded\n";
    } catch (Exception $envException) {
        echo "   ⚠ Environment loading failed: " . $envException->getMessage() . "\n";
        echo "   Continuing without .env file...\n";
    }

    echo "3. Creating application...\n";
    $app = new Viser\Application(__DIR__ . '/..');
    echo "   ✓ Application created\n";

    echo "4. Creating request...\n";
    $request = Viser\Http\Request::capture();
    echo "   ✓ Request created: " . $request->getMethod() . " " . $request->getPathInfo() . "\n";

    echo "5. Handling request...\n";
    $response = $app->handle($request);
    echo "   ✓ Request handled\n";

    echo "6. Sending response...\n";
    $response->send();
    echo "   ✓ Response sent\n";

} catch (Exception $e) {
    echo "\n=== EXCEPTION CAUGHT ===\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "\n=== ERROR CAUGHT ===\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== DEBUG END ===\n";