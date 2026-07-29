<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Hospital Contacts Table
 * Stores multi-channel contact methods (phone, email, emergency hotline) for hospitals.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hospital_contacts', function (Blueprint $table) {
            // Identity Key PK
            $table->id();

            // Foreign Key referencing Hospital Facility
            $table->foreignId('hospital_id')
                ->constrained('hospitals')
                ->onDelete('cascade');

            // Contact Endpoint & Communication Medium
            $table->string('address', 255);
            $table->string('medium', 50);

            // Audit Timestamps
            $table->timestampsTz();

            // Unique Constraint preventing redundant contact entries per hospital
            $table->unique(['hospital_id', 'address'], 'unq_hospital_contacts_hosp_addr');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hospital_contacts');
    }
};
