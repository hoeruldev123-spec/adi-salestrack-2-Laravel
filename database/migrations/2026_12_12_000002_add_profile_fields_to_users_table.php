<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail profil user yang bisa diisi sendiri lewat halaman "Edit Profil".
 *
 * - gender  : MALE | FEMALE. Dipakai untuk memilih foto profil SALES
 *             (sales-pria-* / sales-wanita-*). User lama dibiarkan NULL dan
 *             menampilkan inisial sampai jenis kelamin diisi.
 * - avatar  : nama file foto profil pilihan user di public/img-profile.
 *             NULL = dipilih otomatis sesuai role/gender.
 * - phone, position (jabatan), address, bio: informasi tambahan, opsional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('gender', 10)->nullable()->after('status');
            $table->string('phone', 30)->nullable()->after('gender');
            $table->string('position', 100)->nullable()->after('phone');
            $table->string('address', 500)->nullable()->after('position');
            $table->text('bio')->nullable()->after('address');
            $table->string('avatar', 100)->nullable()->after('bio');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['gender', 'phone', 'position', 'address', 'bio', 'avatar']);
        });
    }
};
