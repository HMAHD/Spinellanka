<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->unsignedBigInteger('booking_id')->nullable()->change();
            $table->unsignedInteger('display_order')->default(0)->after('is_featured')->index();
            $table->boolean('is_sample')->default(false)->after('verified_trip')->index();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropIndex(['display_order']);
            $table->dropIndex(['is_sample']);
            $table->dropColumn(['display_order', 'is_sample']);
        });
    }
};
