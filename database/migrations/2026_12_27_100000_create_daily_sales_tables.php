<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('business_date');
            $table->string('status')->default('open');
            $table->decimal('opening_float', 10, 2)->default(0);
            $table->decimal('drawer_cash', 10, 2)->default(0);
            $table->decimal('cash_taken', 10, 2)->default(0);
            $table->decimal('cash_sales', 10, 2)->default(0);
            $table->decimal('qr_sales', 10, 2)->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('report_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'business_date']);
        });

        Schema::create('daily_sale_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->decimal('cash_sales', 10, 2);
            $table->decimal('qr_sales', 10, 2);
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('opening_float', 10, 2)->default(30);
            $table->unsignedTinyInteger('day_starts_at')->default(12);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['opening_float', 'day_starts_at']);
        });
        Schema::dropIfExists('daily_sale_updates');
        Schema::dropIfExists('daily_sales');
    }
};
