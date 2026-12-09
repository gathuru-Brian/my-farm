<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_page_daily_visits', function (Blueprint $table) {
            $table->date('visit_date')->primary();
            $table->unsignedBigInteger('visits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_page_daily_visits');
    }
};
