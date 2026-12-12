<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('minbak_talents')) {
            Schema::create('minbak_talents', function (Blueprint $table) {
                $table->id();
                $table->string('student_name');
                $table->string('nim')->nullable();
                $table->string('category')->default('E-Sport');
                $table->string('specialty');
                $table->string('achievement')->nullable();
                $table->string('status')->default('ready');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('minbak_talents');
    }
};