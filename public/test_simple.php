<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {
    echo "Testing simple response...\n";
    
    // Test basic Response class
    $response = new \Viser\Http\Response('Hello World');
    echo "Response created: " . $response->getContent() . "\n";
    
    // Test helper function
    $helperResponse = response('Hello from helper');
    echo "Helper response: " . $helperResponse->getContent() . "\n";
    
    // Test JSON response
    $jsonResponse = response()->json(['status' => 'ok']);
    echo "JSON response: " . $jsonResponse->getContent() . "\n";
    
    echo "All tests passed!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
} catch (Error $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}