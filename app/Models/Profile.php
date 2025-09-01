<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'name','headline','about','location','industry','followers','connections',
        'skills_json','recommendations_received','recommendations_given','languages_json'
    ];

    protected $casts = [
        'skills_json' => 'array',
        'languages_json' => 'array',
    ];

    public function experiences(){ return $this->hasMany(Experience::class); }
    public function posts(){ return $this->hasMany(Post::class); }
    public function analyses(){ return $this->hasMany(Analysis::class); }
}
