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
    if (!Schema::hasTable('project_workers')) {
        Schema::create('project_workers', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('project_id')->constrained('projects');
            $t->foreignUuid('worker_id')->constrained('workers');
            $t->date('tgl_mulai');
            $t->date('tgl_selesai')->nullable();
            $t->timestamps();
        });
    }

    Schema::create('build_attendances', function (Blueprint $t) {
        $t->id();
        $t->foreignUuid('project_id')->constrained('projects');
        $t->foreignUuid('worker_id')->constrained('workers');
        $t->date('tanggal');
        $t->string('kategori', 10);
        $t->decimal('jam_kerja', 4, 1);
        $t->decimal('porsi', 4, 3);
        $t->decimal('jam_lembur', 4, 1)->default(0);
        $t->decimal('upah_harian', 15, 2)->nullable();
        $t->decimal('upah_lembur', 15, 2)->default(0);
        $t->unsignedBigInteger('pembayaran_id')->nullable();
        $t->timestamps();
        $t->unique(['project_id', 'worker_id', 'tanggal']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_workers');
        Schema::dropIfExists('build_attendances');
    }
};
