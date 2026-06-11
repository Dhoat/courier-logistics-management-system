<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 50)->unique()->comment('e.g., AWB, MANIFEST, BAG, INVOICE');
            $table->string('prefix', 10)->nullable();
            $table->string('suffix', 10)->nullable();
            $table->unsignedBigInteger('current_value')->default(0);
            $table->integer('pad_length')->default(6);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
