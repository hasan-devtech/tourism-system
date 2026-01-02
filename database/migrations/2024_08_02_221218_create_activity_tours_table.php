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
        Schema::create('activity_tours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->references("id")->on("tours")->onDelete('cascade');
            $table->foreignId('activity_id')->references("id")->on("activities")->onDelete('cascade');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_tours');
    }
};
