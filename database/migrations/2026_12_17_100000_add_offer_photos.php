<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', fn (Blueprint $table) => $table->string('artwork_path')->nullable());
        Schema::table('reviews', fn (Blueprint $table) => $table->string('avatar_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
        Schema::table('promotions', fn (Blueprint $table) => $table->dropColumn('artwork_path'));
    }
};
