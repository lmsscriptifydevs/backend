<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Giggallery extends Model
{
    use HasFactory;
    
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $fillable = [
        'gig_id',
        'image1',
        'image2',
        'image3',
        'video',
        'pdf_file1',
        'pdf_file2'
    ];

    // Yahan se saare getImage1Attribute, getVideoAttribute waghera hata diye gaye hain.
    // Ab Laravel direct SQL column ki value API mein bhej dega (Bina kisi extra URL ke).

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }
}