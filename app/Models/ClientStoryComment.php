<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ClientStoryComment extends Model {
    protected $fillable = [
    'user_id', 
    'client_story_id', 
    'user_name',   // <--- Yeh lazmi hona chahiye
    'comment', 
    'ip_address'
];
    public function user() { return $this->belongsTo(Users::class, 'user_id')->select('id', 'fname', 'lname', 'image'); }
}