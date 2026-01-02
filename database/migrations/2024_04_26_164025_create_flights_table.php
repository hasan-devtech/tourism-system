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
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->string('special_code')->unique()->nullable();
            $table->string('title');
            $table->morphs("flightable");
            $table->tinyInteger("active")->default(0);
            $table->foreignId("departure_city_id")->constrained("cities")->onDelete("restrict");
            $table->foreignId("arrival_city_id")->constrained("cities")->onDelete("restrict");
            $table->dateTime("departure_time");
            $table->dateTime("arrival_time");
            $table->integer("capacity")->nullable();
            $table->integer("available_seats")->nullable();
            $table->decimal('cancellation_fee', 8, 2)->default(0);
            $table->string("contact_info");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flights');
    }
};
