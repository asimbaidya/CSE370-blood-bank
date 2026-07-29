<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Database Migration: Admins Table
 * Manages administrative accounts with role-based access control (RBAC).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            // PostgreSQL identity key primary key
            $table->id();

            // Credentials & Administrative Contact
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('first_name', 50);
            $table->string('last_name', 50)->nullable();
            $table->string('sex', 10);
            $table->date('date_of_birth');

            // Role specification for RBAC authorization enforcement
            $table->string('role', 50)->default('desk_admin');
            $table->string('phone', 20);
            $table->string('image', 255)->default('/asset/admin-avater.png');

            // Timezone-aware Audit Timestamps (TIMESTAMPTZ) & Session Remember Token
            $table->rememberToken();
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
