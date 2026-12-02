<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('suggestion_boxes', function (Blueprint $table) {
            $table->id();
            $table->string('sender_name', 100)->nullable();
            $table->string('sender_nim', 25)->nullable();
            $table->enum('category', ['kritik', 'saran', 'aspirasi', 'keluhan'])->default('aspirasi');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->text('reply')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suggestion_boxes');
    }
};