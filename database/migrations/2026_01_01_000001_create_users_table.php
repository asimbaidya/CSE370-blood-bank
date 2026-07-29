<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Users Table
 * Modernizes legacy MySQL 'user' table to PostgreSQL standard.
 * Implements identity PK, exact decimal coordinates, indexed blood group,
 * and PostgreSQL CHECK constraint for blood group domain validation.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            // Identity Key (BIGINT GENERATED ALWAYS AS IDENTITY in PostgreSQL)
            $table->id();

            // Account Credentials & Unique Identifiers
            $table->string('email', 100)->unique();
            $table->string('password', 255); // Holds Bcrypt / Argon2id secure hash

            // Personal Information
            $table->string('first_name', 50);
            $table->string('last_name', 50)->nullable();
            $table->string('sex', 10);
            $table->date('date_of_birth');

            // Medical & Profile Attributes
            $table->string('blood_group', 5);
            $table->string('image', 255)->default('/asset/user-avater-01.png');
            $table->date('last_donated')->nullable();
            $table->date('last_received')->nullable();
            $table->string('phone', 20);

            // Geographical Position Attributes (Precise Decimal Representation)
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Timezone-aware Audit Timestamps (TIMESTAMPTZ) & Session Remember Token
            $table->rememberToken();
            $table->timestampsTz();

            // Index for high-frequency donor lookup queries by blood group
            $table->index('blood_group', 'idx_users_blood_group');
        });

        // Enterprise Rationale: Enforce DB-level constraint preventing invalid blood types on PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_blood_group CHECK (blood_group IN ('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
