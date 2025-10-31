<?php

require_once __DIR__ . '/vendor/autoload.php';

use ORM\Database;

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