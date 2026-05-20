<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ClientStory extends Model {
    protected $table = 'client_stories';
    protected $fillable = ['user_id', 'title', 'professional_title', 'story_image', 'content', 'projects_posted', 'skills_hired', 'status'];
    protected $casts = ['skills_hired' => 'array'];

    public function user() { return $this->belongsTo(Users::class, 'user_id'); }
    public function comments() { return $this->hasMany(ClientStoryComment::class, 'client_story_id')->latest(); }
    public function likes() { return $this->hasMany(ClientStoryLike::class, 'client_story_id'); }
}