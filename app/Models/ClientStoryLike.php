<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ClientStoryLike extends Model {
    protected $fillable = ['user_id', 'client_story_id', 'ip_address'];
}