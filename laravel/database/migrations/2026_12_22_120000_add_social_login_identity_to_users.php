<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('social_provider', 30)->nullable()->after('email');
            $table->string('social_provider_id', 191)->nullable()->after('social_provider');
            $table->unique(['social_provider', 'social_provider_id'], 'users_social_provider_identity_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_social_provider_identity_unique');
            $table->dropColumn(['social_provider', 'social_provider_id']);
        });
    }
};
