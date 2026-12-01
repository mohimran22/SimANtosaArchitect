<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rab_process_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_process_id')
                  ->constrained('rab_process') // nama tabel ditulis karena tidak jamak
                  ->cascadeOnDelete();
            $table->unsignedInteger('order_no')->default(1);
            $table->string('uraian');
            $table->string('spesifikasi')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_process_specs');
    }
};