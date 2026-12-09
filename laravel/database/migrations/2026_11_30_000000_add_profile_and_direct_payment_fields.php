<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('full_name');
            $table->string('profile_photo_path')->nullable()->after('phone');
            $table->string('mpesa_account_type', 20)->nullable()->after('profile_photo_path');
            $table->string('mpesa_business_number', 30)->nullable()->after('mpesa_account_type');
            $table->string('mpesa_account_number', 50)->nullable()->after('mpesa_business_number');
            $table->string('mpesa_account_name', 150)->nullable()->after('mpesa_account_number');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_mode', 20)->default('standard')->after('delivery_fee');
            $table->timestamp('delivery_fee_quoted_at')->nullable()->after('delivery_mode');
            $table->string('manual_payment_reference', 30)->nullable()->unique()->after('payment_method');
            $table->timestamp('manual_payment_submitted_at')->nullable()->after('manual_payment_reference');
            $table->timestamp('manual_payment_confirmed_at')->nullable()->after('manual_payment_submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['manual_payment_reference']);
            $table->dropColumn([
                'delivery_mode',
                'delivery_fee_quoted_at',
                'manual_payment_reference',
                'manual_payment_submitted_at',
                'manual_payment_confirmed_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'profile_photo_path',
                'mpesa_account_type',
                'mpesa_business_number',
                'mpesa_account_number',
                'mpesa_account_name',
            ]);
        });
    }
};
