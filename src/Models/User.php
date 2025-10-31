<?php

namespace ORM\Models;

use ORM\Model;
use ORM\Relations\Post;
use ORM\Relations\Role;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'surname', 'email', 'password', 'status'
    ];

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id', 'id');
    }

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id',
            'id',
            'id'
        );
    }
}
