<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuccessStory extends Model
{
    use HasFactory;

    // Table name define karna zaroori hai agar Laravel naming convention se hat kar ho
    protected $table = 'success_stories';

    // Mass assignment ke liye allow kiye gaye fields
    protected $fillable = [
        'user_name', 
        'education', 
        'profession', 
        'total_orders', 
        'completed_orders', 
        'join_date', 
        'level', 
        'rating', 
        'portfolio_summary', 
        'story_content', 
        'future_goals', 
        'personality_type', 
        'image_url'
    ];

    /**
     * Relationship: Ek success story ke bohot saare comments ho sakte hain.
     */
    public function comments()
    {
        return $this->hasMany(SuccessStoryComment::class, 'success_story_id')->latest();
    }

    /**
     * Relationship: Ek success story ke bohot saare likes ho sakte hain.
     */
    public function likes()
    {
        return $this->hasMany(SuccessStoryLike::class, 'success_story_id');
    }
}