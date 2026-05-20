<?php
// app/Models/DraftGig.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DraftGig extends Model
{
    use HasFactory;

    protected $table = 'draft_gigs';

    protected $fillable = [
        'user_id',
        'gig_title',
        'category_id',
        'subcategory_id',
        'tags',
        'search_keywords',
        'packages',
        'experience_level',
        'languages',
        'skills',
        'availability',
        'response_time',
        'supported_formats',
        'usage_rights',
        'revisions_included',
        'support_included',
        'description',
        'faqs',
        'requirements',
        'images',
        'videos',
        'pdfs',
        'is_draft',
        'last_saved'
    ];

    protected $casts = [
        // Date casts (CRITICAL - you were missing these!)
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_saved' => 'datetime',

        // Array casts
        'tags' => 'array',
        'search_keywords' => 'array',
        'packages' => 'array',
        'languages' => 'array',
        'skills' => 'array',
        'supported_formats' => 'array',
        'faqs' => 'array',
        'requirements' => 'array',
        'images' => 'array',
        'videos' => 'array',
        'pdfs' => 'array',

        // Boolean casts
        'revisions_included' => 'boolean',
        'support_included' => 'boolean',
        'is_draft' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function gig()
{
    return $this->hasOne(Gig::class, 'draft_id', 'id');
}


}
