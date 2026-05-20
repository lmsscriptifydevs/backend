<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuccessStoryComment extends Model {
    protected $fillable = [
        'user_id',
        'success_story_id',
        'user_name',
        'comment',
        'ip_address'
    ];

    public function user() {
        // 'Users' ko 'User' karein agar aapka default Laravel user model hai
        return $this->belongsTo(User::class, 'user_id')
                    ->select('id', 'fname', 'lname', 'image');
    }
}