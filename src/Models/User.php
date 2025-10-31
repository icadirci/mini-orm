<?php

namespace ORM\Models;

use ORM\Model;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'surname', 'email', 'password', 'status'
    ];
}
