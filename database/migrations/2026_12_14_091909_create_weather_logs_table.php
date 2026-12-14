<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('weather_logs', function (Blueprint $table) {
            $table->id();
            $table->string('city')->index();
            $table->string('condition'); // Cerah, Berawan, Hujan Ringan, dll
            $table->decimal('temperature', 5, 2); // dalam Celcius
            $table->integer('humidity'); // dalam persen (%)
            $table->decimal('wind_speed', 5, 2); // km/jam
            $table->text('farming_advice')->nullable(); // Rekomendasi pertanian
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_logs');
    }
};