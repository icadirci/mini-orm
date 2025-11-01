<?php

require_once __DIR__ . '/../vendor/autoload.php';

use ORM\Database;
use ORM\Models\Post;
use ORM\Models\User;

Database::connect();

echo "Seeding database...\n";

$users = [
    ['name' => 'İbrahim Halil', 'surname' => 'Çadırcı', 'email' => 'ibrahimh.cadirci@gmail.com', 'password' => md5('123456'), 'status' => 'active'],
    ['name' => 'Ayşe', 'surname' => 'Ayşe', 'email' => 'ayse@example.com', 'password' => md5('123456'), 'status' => 'active']
];
$userIds = [];
foreach ($users as $user) {
    $user = User::create($user);
    array_push($userIds, $user['id']);
}


echo "✅ Users seeded\n";

$posts = [
    ['title' => 'Test Post 1', 'content' => 'This is a test content for post 1. Lorem ipsum test data.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 2', 'content' => 'This is a test content for post 2. Dummy lorem ipsum text here.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 3', 'content' => 'This is a test content for post 3. Sample test data only.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 4', 'content' => 'This is a test content for post 4. Lorem ipsum placeholder.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 5', 'content' => 'This is a test content for post 5. Development testing text.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 6', 'content' => 'This is a test content for post 6. Random seed content.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 7', 'content' => 'This is a test content for post 7. Generated for ORM seeding.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 8', 'content' => 'This is a test content for post 8. Seeder placeholder post.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 9', 'content' => 'This is a test content for post 9. Data for testing relations.', 'user_id' => $userIds[array_rand($userIds, 1)]],
    ['title' => 'Test Post 10', 'content' => 'This is a test content for post 10. ORM seed example record.', 'user_id' => $userIds[array_rand($userIds, 1)]],
];

foreach ($posts as $post) {
    Post::create($post);
}

echo "✅ Posts seeded\n";
echo "Database seeding completed!";