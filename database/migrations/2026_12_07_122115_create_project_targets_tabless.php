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
        Schema::create('project_targets', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('project_id')->unique()->constrained('projects')->cascadeOnDelete();
            $t->bigInteger('omset')->default(0);
            $t->bigInteger('cost')->default(0);
            $t->bigInteger('profit')->default(0);
            $t->timestamps();
            $t->unique('project_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_targets');
    }
};
