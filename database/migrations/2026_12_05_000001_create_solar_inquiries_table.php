<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('address', 500);
            $table->text('message')->nullable();
            $table->string('provider', 30);
            $table->decimal('monthly_bill', 14, 2);
            $table->decimal('provider_rate', 10, 4);
            $table->json('estimate');
            $table->json('appliances');
            $table->string('status', 20)->default('New')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_inquiries');
    }
};
