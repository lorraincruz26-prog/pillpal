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
        Schema::table('audit_logs', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['admin_id']);

            // Make admin_id nullable
            $table->unsignedBigInteger('admin_id')->nullable()->change();

            // Recreate the foreign key constraint (nullable)
            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['admin_id']);

            // Make admin_id not nullable again
            $table->unsignedBigInteger('admin_id')->nullable(false)->change();

            // Recreate the foreign key constraint (not nullable)
            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
