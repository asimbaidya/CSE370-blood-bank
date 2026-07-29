<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Hospitals Table
 * Stores verified medical facility profiles and geo-coordinates.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hospitals', function (Blueprint $table) {
            // Identity primary key
            $table->id();

            // Authentication & Contact Information
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('name', 100);
            $table->string('address', 255);
            $table->string('phone', 20);
            $table->string('image', 255)->default('/asset/default-hospital.png');

            // Geo-coordinates for location-based hospital lookup
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Timezone-aware Audit Timestamps (TIMESTAMPTZ)
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hospitals');
    }
};
