<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('upz_profiles', function (Blueprint $table) {
            $table->string('signature_left_title')->nullable()->after('treasurer_name');
            $table->string('signature_right_title')->nullable()->after('signature_left_title');
        });
    }

    public function down(): void
    {
        Schema::table('upz_profiles', function (Blueprint $table) {
            $table->dropColumn(['signature_left_title', 'signature_right_title']);
        });
    }
};
