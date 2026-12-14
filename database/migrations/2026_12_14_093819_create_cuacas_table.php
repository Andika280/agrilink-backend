<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cuacas', function (Blueprint $table) {
            $table->id();
            $table->string('kota')->index();
            $table->string('kondisi'); // Contoh: Cerah, Berawan, Hujan Ringan
            $table->decimal('suhu', 5, 2); // Celcius
            $table->integer('kelembaban'); // Persen (%)
            $table->decimal('kecepatan_angin', 5, 2); // km/jam
            $table->text('rekomendasi_tanam')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuacas');
    }
};