<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('program_tasks', function (Blueprint $table) {
            $table->foreignId('work_program_id')->nullable()->change();
            $table->foreignId('assigned_by_user_id')
                ->nullable()
                ->after('work_program_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('category_label', 120)
                ->nullable()
                ->after('assigned_to_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('program_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_by_user_id');
            $table->dropColumn('category_label');
        });
    }
};