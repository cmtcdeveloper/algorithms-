<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('overall')->default(0);
            $table->json('breakdown_json')->nullable();
            $table->json('keywords_json')->nullable();
            $table->timestamps();
        });
        Schema::create('recommendation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('impact')->default(3);
            $table->unsignedTinyInteger('effort')->default(3);
            $table->text('text')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('recommendation_items');
        Schema::dropIfExists('analyses');
    }
};
