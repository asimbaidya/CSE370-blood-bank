<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Blood Bank Contacts Table
 * Stores contact medium endpoints for centralized blood bank facilities.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blood_bank_contacts', function (Blueprint $table) {
            // Identity Key PK
            $table->id();

            // Foreign Key referencing Blood Bank Repository
            $table->foreignId('blood_bank_id')
                ->constrained('blood_banks')
                ->onDelete('cascade');

            // Contact Endpoint & Medium
            $table->string('address', 255);
            $table->string('medium', 50);

            // Audit Timestamps
            $table->timestampsTz();

            // Unique Constraint on blood bank contact channels
            $table->unique(['blood_bank_id', 'address'], 'unq_blood_bank_contacts_bb_addr');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_bank_contacts');
    }
};
