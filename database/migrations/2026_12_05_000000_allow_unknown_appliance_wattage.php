<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_appliances', function (Blueprint $table) {
            $table->decimal('watts', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Unknown wattages must be filled in before restoring a non-null column.
        if (\Illuminate\Support\Facades\DB::table('assessment_appliances')->whereNull('watts')->exists()) {
            throw new \RuntimeException('Fill in unknown appliance wattages before rolling back this migration.');
        }

        Schema::table('assessment_appliances', function (Blueprint $table) {
            $table->decimal('watts', 10, 2)->nullable(false)->change();
        });
    }
};
