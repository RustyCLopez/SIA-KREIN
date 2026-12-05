
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solar_assessments', function (Blueprint $table) {
            // Allow assessments without an electricity bill.
            $table->decimal('monthly_bill', 12, 2)
                ->nullable()
                ->change();

            // Do not assume a default electricity tariff.
            $table->decimal('provider_rate', 10, 4)
                ->nullable()
                ->default(null)
                ->change();

            // Actual monthly electricity consumption.
            $table->decimal('bill_kwh', 10, 2)
                ->nullable()
                ->after('monthly_bill');

            // Battery sizing may be pending.
            $table->decimal('battery_kwh', 10, 2)
                ->nullable()
                ->default(null)
                ->change();

            // Costs and savings may be unavailable.
            $table->decimal('estimated_monthly_savings', 12, 2)
                ->nullable()
                ->change();

            $table->decimal('estimated_system_cost', 14, 2)
                ->nullable()
                ->default(null)
                ->change();

            $table->decimal('estimated_battery_cost', 14, 2)
                ->nullable()
                ->default(null)
                ->change();

            $table->decimal('estimated_total_cost', 14, 2)
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('solar_assessments', function (Blueprint $table) {
            $table->decimal('monthly_bill', 12, 2)
                ->nullable(false)
                ->change();

            $table->decimal('provider_rate', 10, 4)
                ->default(12.50)
                ->nullable(false)
                ->change();

            $table->dropColumn('bill_kwh');

            $table->decimal('battery_kwh', 10, 2)
                ->default(0)
                ->nullable(false)
                ->change();

            $table->decimal('estimated_monthly_savings', 12, 2)
                ->nullable(false)
                ->change();

            $table->decimal('estimated_system_cost', 14, 2)
                ->default(0)
                ->nullable(false)
                ->change();

            $table->decimal('estimated_battery_cost', 14, 2)
                ->default(0)
                ->nullable(false)
                ->change();

            $table->decimal('estimated_total_cost', 14, 2)
                ->nullable(false)
                ->change();
        });
    }
};
