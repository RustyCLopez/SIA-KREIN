<?php

use App\Models\SolarInquiry;
use App\Services\InquiryCustomerLinker;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone', 30)->change();
        });
        Schema::table('solar_inquiries', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
        });

        SolarInquiry::whereNull('customer_id')->orderBy('id')->chunkById(100, function ($inquiries) {
            foreach ($inquiries as $inquiry) {
                DB::transaction(fn () => app(InquiryCustomerLinker::class)->link($inquiry));
            }
        });
    }

    public function down(): void
    {
        if (DB::table('customers')->whereRaw('LENGTH(phone) > 20')->exists()) {
            throw new RuntimeException('Shorten customer phone values before rolling back this migration.');
        }

        Schema::table('solar_inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone', 20)->change();
        });
    }
};
