<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->unsignedBigInteger('job_order_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('maintenance_records')->whereNull('job_order_id')->exists()) {
            throw new RuntimeException('Direct maintenance records must be linked to job orders before rolling back.');
        }

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->unsignedBigInteger('job_order_id')->nullable(false)->change();
        });
    }
};
