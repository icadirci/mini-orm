<?php
namespace ORM\Models;

use ORM\Model;

class Post extends Model
{
    protected string $table = 'posts';
    protected array $fillable = [
        'user_id', 'title', 'content', 'status', 'user_id'
    ];

    public function user(bool $asRelation = false)
    {
        return $this->belongsTo(User::class, 'user_id', 'id', $asRelation);
    }
}
