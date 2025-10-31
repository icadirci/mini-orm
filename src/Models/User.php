<?php

namespace ORM\Models;

use ORM\Model;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'surname', 'email', 'password', 'status'
    ];

    public function posts(bool $asRelation = false)
    {
        return $this->hasMany(Post::class, 'user_id', 'id', $asRelation);
    }

    public function roles(bool $asRelation = false)
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id',
            'id',
            'id',
            $asRelation
        );
    }
}
