<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== STEP BY STEP DEBUG ===\n";

try {
    echo "Step 1: Loading autoloader...\n";
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "✓ Autoloader loaded\n";

    echo "Step 2: Loading environment...\n";
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "✓ Environment loaded\n";

    echo "Step 3: Creating application instance...\n";
    $app = new \Viser\Application(__DIR__ . '/..');
    echo "✓ Application created\n";

    echo "Step 4: Capturing request...\n";
    $request = \Viser\Http\Request::capture();
    echo "✓ Request captured: " . $request->getMethod() . " " . $request->getPathInfo() . "\n";

    echo "Step 5: Testing if app has handle method...\n";
    if (method_exists($app, 'handle')) {
        echo "✓ Handle method exists\n";
    } else {
        echo "✗ Handle method does NOT exist\n";
        exit(1);
    }

    echo "Step 6: Attempting to handle request...\n";
    $response = $app->handle($request);
    echo "✓ Request handled successfully\n";

    echo "Step 7: Checking response type...\n";
    echo "Response type: " . get_class($response) . "\n";

    echo "Step 8: Sending response...\n";
    $response->send();
    echo "✓ Response sent\n";

} catch (Exception $e) {
    echo "\n=== EXCEPTION IN STEP BY STEP ===\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "\n=== ERROR IN STEP BY STEP ===\n";
    echo "Type: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== STEP BY STEP DEBUG END ===\n";