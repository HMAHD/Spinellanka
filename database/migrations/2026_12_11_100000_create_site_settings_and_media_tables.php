<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique();
            $table->string('group', 48)->index();
            $table->boolean('is_secret')->default(false);
            $table->text('value_plain')->nullable();
            $table->longText('value_encrypted')->nullable();
            $table->string('value_last4', 12)->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('managed_media_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('slot', 80)->unique();
            $table->string('disk', 32)->default('public');
            $table->string('file_path', 500);
            $table->string('webp_path', 500)->nullable();
            $table->string('avif_path', 500)->nullable();
            $table->string('mime_type', 80);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('file_size');
            $table->string('sha256', 64);
            $table->string('alt_text', 255);
            $table->string('source_credit', 255)->nullable();
            $table->string('license_name', 120)->nullable();
            $table->string('license_url', 500)->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('installation_states', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 32)->default('pending');
            $table->json('completed_steps')->nullable();
            $table->timestamp('installed_at')->nullable();
            $table->string('installed_by_email', 191)->nullable();
            $table->string('app_url', 255)->nullable();
            $table->string('version', 48)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_states');
        Schema::dropIfExists('managed_media_assets');
        Schema::dropIfExists('site_settings');
    }
};
