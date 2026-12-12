<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->boolean('is_demo_account')->default(false)->after('must_change_password');
        });

        Schema::table('deals', function (Blueprint $table): void {
            $table->boolean('is_sample')->default(false)->after('is_featured');
            $table->timestamp('verified_at')->nullable()->after('expires_at');
            $table->foreignId('verified_by_user_id')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->boolean('is_sample')->default(false)->after('priority');
            $table->timestamp('verified_at')->nullable()->after('ends_at');
            $table->foreignId('verified_by_user_id')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropColumn(['is_sample', 'verified_at']);
        });

        Schema::table('deals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropColumn(['is_sample', 'verified_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['must_change_password', 'is_demo_account']);
        });
    }
};
