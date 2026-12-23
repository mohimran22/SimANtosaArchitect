<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('build_attendance_files', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('project_id')->constrained('projects');
            $t->date('tanggal');
            $t->string('path');
            $t->string('nama_asli');
            $t->timestamps();
            $t->index(['project_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('build_attendance_files');
    }
};
