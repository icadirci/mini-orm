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

echo '<pre>';
if (User::where('email', 'ibrahimh.cadirci@gmail.com')->exists()) {
    echo "User exists.\n";
} else {
    $user = User::create(['name' => 'İbrahim Halil', 'surname' => 'Çadırcı', 'email' => 'ibrahimh.cadirci@gmail.com', 'password' => md5('123456'), 'status' => 'active']);
}

// Find
print_r(User::first());