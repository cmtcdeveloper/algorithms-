<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('headline')->nullable();
            $table->text('about')->nullable();
            $table->string('location')->nullable();
            $table->string('industry')->nullable();
            $table->unsignedInteger('followers')->default(0);
            $table->unsignedInteger('connections')->default(0);
            $table->json('skills_json')->nullable();
            $table->unsignedTinyInteger('recommendations_received')->default(0);
            $table->unsignedTinyInteger('recommendations_given')->default(0);
            $table->json('languages_json')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
