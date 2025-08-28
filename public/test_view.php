<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {
    echo "Testing ViewManager...\n";
    
    $viewManager = new \Viser\View\ViewManager();
    echo "ViewManager created successfully\n";
    
    $data = ['title' => 'Test Title'];
    echo "Data prepared\n";
    
    $content = $viewManager->render('welcome', $data);
    echo "View rendered successfully\n";
    
    echo $content;
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
} catch (Error $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
}