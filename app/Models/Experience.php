<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Experience extends Model
{
    use HasFactory;

    protected $fillable = ['profile_id','title','company','start','end','bullets_json'];
    protected $casts = ['bullets_json' => 'array','start'=>'date','end'=>'date'];
    public function profile(){ return $this->belongsTo(Profile::class); }
}
