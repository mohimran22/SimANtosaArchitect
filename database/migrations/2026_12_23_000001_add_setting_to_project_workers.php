<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_workers', function (Blueprint $t) {
            $t->string('kategori', 10)->default('tukang');
            $t->decimal('upah_jam', 15, 2)->nullable();
            $t->decimal('upah_lembur', 15, 2)->nullable();
        });

        if (!Schema::hasColumn('build_attendances', 'upah_jam')) {
            Schema::table('build_attendances', function (Blueprint $t) {
                $t->decimal('upah_jam', 15, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        Schema::table('project_workers', function (Blueprint $t) {
            $t->dropColumn(['kategori', 'upah_jam', 'upah_lembur']);
        });
    }
};
