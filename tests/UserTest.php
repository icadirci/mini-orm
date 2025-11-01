<?php

namespace Tests;

use ORM\Models\User;

class UserTest extends TestCase
{
    public function test_user_can_be_created()
    {
        $user = User::create([
            'name' => 'Ali',
            'surname' => 'Yılmaz',
            'email' => 'ali@test.com',
            'password' => '123',
            'status' => 'active',
        ]);

        $this->assertEquals('Ali', $user['name']);
    }

    public function test_user_can_be_found()
    {
        User::create([
            'name' => 'Ali',
            'surname' => 'Yılmaz',
            'email' => 'ali@test.com',
            'password' => '123',
            'status' => 'active',
        ]);

        $user = User::where('email', 'ali@test.com')->first();

        $this->assertEquals('Ali', $user['name']);
    }
}
