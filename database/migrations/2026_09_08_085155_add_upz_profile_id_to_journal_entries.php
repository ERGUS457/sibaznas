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
        // Pada database lama kolom ini sudah ditambahkan & di-backfill manual.
        // Guard berikut memastikan instalasi baru tetap mendapat kolomnya.
        if (! Schema::hasColumn('journal_entries', 'upz_profile_id')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->foreignId('upz_profile_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('upz_profiles')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('journal_entries', 'upz_profile_id')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropForeign(['upz_profile_id']);
                $table->dropColumn('upz_profile_id');
            });
        }
    }
};
