<?php

namespace Tests;

use ORM\Models\User;
use ORM\Models\Post;

class PostTest extends TestCase
{
    public function test_post_belongs_to_user()
    {
        $user = User::create([
            'name' => 'Ali',
            'surname' => 'Yılmaz',
            'email' => 'ali@test.com',
            'password' => '123',
            'status' => 'active',
        ]);

        $post = Post::create([
            'user_id' => $user['id'],
            'title' => 'Test Post',
            'content' => 'Content'
        ]);

        $this->assertEquals('Ali', $post->user['name']); // lazy load
    }

    public function test_user_has_many_posts()
    {
        $user = User::create([
            'name' => 'Ali',
            'surname' => 'Yılmaz',
            'email' => 'ali@test.com',
            'password' => '123',
            'status' => 'active',
        ]);

        Post::create([
            'user_id' => $user['id'],
            'title' => 'Post 1',
            'content' => 'A'
        ]);

        Post::create([
            'user_id' => $user['id'],
            'title' => 'Post 2',
            'content' => 'B'
        ]);

        $posts = $user->posts; // hasMany lazy load

        $this->assertCount(2, $posts);
    }

    public function test_eager_loading()
    {
        $user = User::create([
            'name' => 'Ali',
            'surname' => 'Yılmaz',
            'email' => 'ali@test.com',
            'password' => '123',
            'status' => 'active',
        ]);

        Post::create([
            'user_id' => $user['id'],
            'title' => 'Test',
            'content' => 'C'
        ]);

        $posts = Post::with('user')->get();

        $this->assertEquals('Ali', $posts[0]['user']['name']);
    }
}
