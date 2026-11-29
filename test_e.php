<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$test1 = "<script>alert('xss')</script>";
$test2 = '<img src="x" onerror="alert(1)">';

echo "Test 1: " . e($test1) . "\n";
echo "Test 2: " . e($test2) . "\n";