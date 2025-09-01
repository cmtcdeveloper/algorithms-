<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['profile_id','posted_at','text','likes','comments','shares'];
    protected $casts = ['posted_at'=>'datetime'];
    public function profile(){ return $this->belongsTo(Profile::class); }
}
