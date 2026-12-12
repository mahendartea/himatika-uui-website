<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ristek_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('creator_name');
            $table->string('creator_nim')->nullable();
            $table->string('category')->default('Web'); // Web, Mobile, IoT, Cyber, AI/Data
            $table->string('repo_url')->nullable();
            $table->string('demo_url')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('curated'); // draft, curated, featured
            $table->timestamps();
        });

        Schema::create('humas_partners', function (Blueprint $table) {
            $table->id();
            $table->string('organization');
            $table->string('type')->default('Himpunan'); // Himpunan, Kampus, Komunitas, Sponsor, Media Partner
            $table->string('pic_name')->nullable();
            $table->string('contact')->nullable();
            $table->string('status')->default('active'); // prospect, active, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('humas_partners');
        Schema::dropIfExists('ristek_projects');
    }
};