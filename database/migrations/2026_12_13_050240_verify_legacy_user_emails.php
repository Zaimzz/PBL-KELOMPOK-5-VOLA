<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->where('created_at', '<', '2026-12-12 00:00:00')
            ->update(['email_verified_at' => DB::raw('created_at')]);
    }

    /**
     * Email acceptance cannot be reversed without invalidating accounts that were already verified.
     */
    public function down(): void
    {
        throw new LogicException('Status email akun lama dipertahankan. Gunakan migrasi baru untuk mengubah kebijakan verifikasi.');
    }
};
