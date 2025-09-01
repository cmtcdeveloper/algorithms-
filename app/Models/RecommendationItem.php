<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecommendationItem extends Model
{
    use HasFactory;

    protected $fillable = ['analysis_id','title','impact','effort','text'];
    public function analysis(){ return $this->belongsTo(Analysis::class); }
}
