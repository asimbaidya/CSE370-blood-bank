<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Blood Banks Table
 * Modernizes legacy string PK ('name') into surrogate identity PK while preserving
 * unique name constraints for clean foreign key relationships and index efficiency.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blood_banks', function (Blueprint $table) {
            // Primary Identity Key
            $table->id();

            // Facility Attributes
            $table->string('name', 100)->unique();
            $table->string('image', 255)->default('/asset/bloodbank.png');
            $table->string('address', 255);

            // Geo-location parameters
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Audit Timestamps
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_banks');
    }
};
