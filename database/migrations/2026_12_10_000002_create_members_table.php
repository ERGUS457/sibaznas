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
        // MemberController dapat membuat tabel ini lebih dulu saat production
        // belum sempat menjalankan migrasi; buat migrasi tetap aman dijalankan.
        if (Schema::hasTable('members')) {
            return;
        }

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upz_profile_id')->constrained('upz_profiles')->cascadeOnDelete();
            $table->string('name');
            $table->string('position'); // Jabatan kepengurusan, mis. Ketua, Sekretaris, Bendahara, Anggota
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->date('start_date')->nullable(); // Awal masa jabatan
            $table->date('end_date')->nullable(); // Akhir masa jabatan
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['upz_profile_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
