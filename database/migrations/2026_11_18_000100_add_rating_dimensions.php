<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_ratings', function (Blueprint $table) {
            $table->unsignedTinyInteger('trainer_rating')->nullable();
            $table->unsignedTinyInteger('content_rating')->nullable();
            $table->unsignedTinyInteger('organization_rating')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_ratings', function (Blueprint $table) {
            $table->dropColumn(['trainer_rating', 'content_rating', 'organization_rating']);
        });
    }
};
