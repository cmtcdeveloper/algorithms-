<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Analysis extends Model
{
    use HasFactory;

    protected $fillable = ['profile_id','overall','breakdown_json','keywords_json'];
    protected $casts = ['breakdown_json'=>'array','keywords_json'=>'array'];
    public function profile(){ return $this->belongsTo(Profile::class); }
    public function items(){ return $this->hasMany(RecommendationItem::class); }
}
