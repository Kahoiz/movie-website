<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // A title is identified by its TMDB id *plus* its media type: ids are only unique within
            // a type, so movie 550 and TV 550 are unrelated titles. Stored as a string rather than a
            // MySQL enum so a new type wouldn't need a schema change — App\Enums\MediaType is what
            // validates the value on write.
            $table->unsignedInteger('tmdb_id');
            $table->string('media_type', 10);

            $table->timestamps();

            // The database is what stops the same title being saved twice; double-clicks and
            // concurrent requests can't slip past it the way an application-level check can.
            $table->unique(['user_id', 'tmdb_id', 'media_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};
