<?php

use App\Support\GenderGuesser;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - avatar_upload: nama file foto yang diunggah user sendiri
 *   (storage/app/public/avatars). Bila terisi, dipakai sebagai foto profil.
 * - Mengisi jenis kelamin user SALES yang masih kosong berdasarkan tebakan
 *   nama depan, supaya foto profil sales pria/wanita langsung tampil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_upload', 100)->nullable()->after('avatar');
        });

        $salesRoleId = DB::table('roles')->where('name', 'SALES')->value('id');
        if (! $salesRoleId) {
            return;
        }

        DB::table('users')
            ->where('role_id', $salesRoleId)
            ->whereNull('gender')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function ($user) {
                $gender = GenderGuesser::guess($user->name);
                if ($gender) {
                    DB::table('users')->where('id', $user->id)->update(['gender' => $gender]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_upload');
        });
    }
};
