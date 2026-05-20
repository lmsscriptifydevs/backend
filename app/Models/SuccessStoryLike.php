<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuccessStoryLike extends Model {
    protected $fillable = ['user_id', 'success_story_id', 'ip_address'];
}