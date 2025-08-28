<?php

// Debug script to test simple view rendering without Blade
try {
    echo "<h1>Simple View Debug Test</h1>";
    
    // Test autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "<p>✓ Autoloader loaded</p>";
    
    // Test environment
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";
    
    // Create a simple PHP view file for testing
    $simpleViewPath = __DIR__ . '/../app/Views/simple.php';
    $simpleViewContent = '<!DOCTYPE html>
<html>
<head>
    <title><?= $title ?? "Simple View" ?></title>
</head>
<body>
    <h1><?= $title ?? "Simple View" ?></h1>
    <p><?= $message ?? "Hello from simple view!" ?></p>
</body>
</html>';
    
    file_put_contents($simpleViewPath, $simpleViewContent);
    echo "<p>✓ Simple view file created</p>";
    
    // Test ViewManager with simple PHP view
    try {
        $absoluteViewPath = realpath(__DIR__ . '/../app/Views');
        $absoluteCachePath = realpath(__DIR__ . '/../storage/cache') . '/views';
        
        $viewManager = new \Viser\View\ViewManager($absoluteViewPath, $absoluteCachePath);
        echo "<p>✓ ViewManager created successfully</p>";
        
        // Test simple view existence
        if ($viewManager->exists('simple')) {
            echo "<p>✓ simple view exists</p>";
        } else {
            echo "<p>✗ simple view not found</p>";
        }
        
        // Test simple view rendering
        try {
            $data = [
                'title' => 'Simple Test Title',
                'message' => 'This is a simple PHP view test'
            ];
            
            $content = $viewManager->render('simple', $data);
            echo "<p>✓ Simple view rendered successfully</p>";
            echo "<p>Content length: " . strlen($content) . " characters</p>";
            echo "<details><summary>Rendered content</summary><pre>" . htmlspecialchars($content) . "</pre></details>";
            
        } catch (Exception $renderException) {
            echo "<p>✗ Error rendering simple view:</p>";
            echo "<p><strong>Message:</strong> " . htmlspecialchars($renderException->getMessage()) . "</p>";
            echo "<p><strong>File:</strong> " . htmlspecialchars($renderException->getFile()) . "</p>";
            echo "<p><strong>Line:</strong> " . $renderException->getLine() . "</p>";
            echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($renderException->getTraceAsString()) . "</pre></details>";
        }
        
    } catch (Exception $vmException) {
        echo "<p>✗ Error creating ViewManager:</p>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($vmException->getMessage()) . "</p>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($vmException->getFile()) . "</p>";
        echo "<p><strong>Line:</strong> " . $vmException->getLine() . "</p>";
        echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($vmException->getTraceAsString()) . "</pre></details>";
    }
    
    echo "<p><strong>Simple view tests completed!</strong></p>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
} catch (Error $e) {
    echo "<h2>Fatal Error:</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "<details><summary>Stack trace</summary><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>";
}