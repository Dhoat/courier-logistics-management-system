<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('franchise_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('applicant_name');
            $table->string('email');
            $table->string('phone');
            $table->string('city');
            $table->string('state');
            $table->decimal('investment_budget', 15, 2)->nullable();
            $table->text('additional_info')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, REVIEWING, APPROVED, REJECTED
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchise_applications');
    }
};
