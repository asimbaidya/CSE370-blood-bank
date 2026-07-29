<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Blood Bags Table
 * Tracks physical blood units with foreign keys to Donor (Users), Hospital, and Blood Bank.
 * Includes PostgreSQL CHECK constraints (quantity > 0, blood_group domain) and composite indexes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blood_bags', function (Blueprint $table) {
            // Identity Key PK
            $table->id();

            // Blood Inventory Properties
            $table->string('blood_group', 5);
            $table->date('date_taken')->nullable();
            $table->date('date_collected');
            $table->decimal('quantity', 8, 2)->default(500.00); // Standard volume in mL
            $table->boolean('available')->default(true);

            // Foreign Key Relationships
            $table->foreignId('donor_id')
                ->comment('Foreign Key referencing donor user account')
                ->constrained('users')
                ->onDelete('cascade');

            $table->foreignId('hospital_id')
                ->nullable()
                ->comment('Foreign Key referencing host hospital facility')
                ->constrained('hospitals')
                ->onDelete('set null');

            $table->foreignId('blood_bank_id')
                ->nullable()
                ->comment('Foreign Key referencing holding blood bank repository')
                ->constrained('blood_banks')
                ->onDelete('set null');

            // Audit Timestamps
            $table->timestampsTz();

            // Composite index for rapid availability queries filtered by blood group
            $table->index(['blood_group', 'available'], 'idx_blood_bags_group_avail');
        });

        // Enterprise Rationale: Database level integrity checking
        DB::statement("ALTER TABLE blood_bags ADD CONSTRAINT check_blood_bags_quantity CHECK (quantity > 0)");
        DB::statement("ALTER TABLE blood_bags ADD CONSTRAINT check_blood_bags_group CHECK (blood_group IN ('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_bags');
    }
};
