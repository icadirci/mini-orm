<?php

require_once __DIR__ . '/vendor/autoload.php';

use ORM\Database;
use ORM\Models\User;

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Load Environment and connect DB
try {
    Database::connect();
    echo "Database connected successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}


$user = User::create(['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'secret']);
print_r($user);

// Find
print_r(User::find(1));