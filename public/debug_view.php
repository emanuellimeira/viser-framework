<?php

// Debug script to test ViewManager specifically
try {
    echo "<h1>ViewManager Debug Test</h1>";
    
    // Test autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "<p>✓ Autoloader loaded</p>";
    
    // Test environment
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    echo "<p>✓ Environment loaded</p>";
    
    // Test ViewManager instantiation
    echo "<p>Testing ViewManager...</p>";
    
    $viewPath = __DIR__ . '/../app/Views';
    $cachePath = __DIR__ . '/../storage/cache/views';
    
    echo "<p>View path: " . $viewPath . "</p>";
    echo "<p>Cache path: " . $cachePath . "</p>";
    
    if (is_dir($viewPath)) {
        echo "<p>✓ View directory exists</p>";
    } else {
        echo "<p>✗ View directory does not exist</p>";
    }
    
    if (is_dir($cachePath)) {
        echo "<p>✓ Cache directory exists</p>";
    } else {
        echo "<p>✗ Cache directory does not exist</p>";
    }
    
    // Test ViewManager creation
    try {
        // Test with explicit paths
        $absoluteViewPath = realpath(__DIR__ . '/../app/Views');
        $absoluteCachePath = realpath(__DIR__ . '/../storage/cache') . '/views';
        
        echo "<p>Absolute view path: " . $absoluteViewPath . "</p>";
        echo "<p>Absolute cache path: " . $absoluteCachePath . "</p>";
        
        $viewManager = new \Viser\View\ViewManager($absoluteViewPath, $absoluteCachePath);
        echo "<p>✓ ViewManager created successfully</p>";
        
        // Test view existence
        if ($viewManager->exists('welcome')) {
            echo "<p>✓ welcome view exists</p>";
        } else {
            echo "<p>✗ welcome view not found</p>";
        }
        
        // Test view rendering
        try {
            $data = [
                'title' => 'Test Title',
                'subtitle' => 'Test Subtitle',
                'message' => 'Test Message'
            ];
            
            $content = $viewManager->render('welcome', $data);
            echo "<p>✓ View rendered successfully</p>";
            echo "<p>Content length: " . strlen($content) . " characters</p>";
            
        } catch (Exception $renderException) {
            echo "<p>✗ Error rendering view:</p>";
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
    
    echo "<p><strong>ViewManager tests completed!</strong></p>";
    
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