<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Searches Table
 * Records blood donation search requests with request/resolve timestamps and user FKs.
 * Modernizes legacy string status ('0'/'1') into PostgreSQL boolean (false = open, true = resolved).
 * Features composite index on (blood_group, search_status) for optimized search query execution.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('searches', function (Blueprint $table) {
            // Identity Key PK
            $table->id();

            // Search Post Content & Classification
            $table->text('content')->default('Request for Blood Donation');
            $table->string('blood_group', 5);

            // Boolean Search Resolution Status (false = open request, true = resolved)
            $table->boolean('search_status')->default(false);

            // Timestamp with Time Zone (TIMESTAMPTZ for high-precision audit)
            $table->timestampTz('request_time');
            $table->timestampTz('resolve_time')->nullable();

            // Foreign Keys to Users Entity
            $table->foreignId('request_by')
                ->comment('Foreign Key referencing user who created the search request')
                ->constrained('users')
                ->onDelete('cascade');

            $table->foreignId('resolve_by')
                ->nullable()
                ->comment('Foreign Key referencing user who fulfilled/resolved the request')
                ->constrained('users')
                ->onDelete('set null');

            // Timezone-aware Audit Timestamps
            $table->timestampsTz();

            // Composite Index on search query fields for fast lookup of open requests by blood group
            $table->index(['blood_group', 'search_status'], 'idx_searches_group_status');
        });

        // Enterprise Rationale: Database level constraint for valid blood types
        DB::statement("ALTER TABLE searches ADD CONSTRAINT check_searches_blood_group CHECK (blood_group IN ('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('searches');
    }
};
