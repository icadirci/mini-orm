<?php

require_once __DIR__ . '/vendor/autoload.php';

use ORM\Database;
use ORM\Models\Post;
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
if (!User::where('email', 'ibrahimh.cadirci@gmail.com')->exists()) {
    $user = User::create(['name' => 'İbrahim Halil', 'surname' => 'Çadırcı', 'email' => 'ibrahimh.cadirci@gmail.com', 'password' => md5('123456'), 'status' => 'active']);
}

// Find
$user = User::first();
print_r($user);

echo '<br><br>';



Post::create([
    'title' => 'Test Post '. rand(1,1000),
    'content' => 'This is the content of the first post.',
    'user_id' => $user['id'],
    'status' => 'active'
]);


echo 'Total Posts: ' . Post::count() . "\n";


$posts = Post::with('user')->get();
foreach ($posts as $post) {
    print_r($post->title);
    echo "\n";
}

echo '<br><br>';
