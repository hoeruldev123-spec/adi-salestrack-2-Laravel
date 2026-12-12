<?php

use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Company baru bisa dibuat oleh SALES (dari form Opportunity) dengan status
 * "belum diverifikasi". Sales Manager / Admin yang memverifikasi.
 *
 * - npwp              : opsional, disimpan hanya digit, dipakai untuk cek duplikat.
 * - normalized_name   : nama tanpa badan usaha/tanda baca ("PT. ABC" -> "abc"),
 *                       dipakai untuk cek duplikat.
 * - verification_status: VERIFIED | UNVERIFIED. Data lama dianggap VERIFIED.
 * - created_by / verified_by / verified_at: jejak siapa membuat & memverifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('npwp', 20)->nullable()->after('name');
            $table->string('normalized_name')->nullable()->after('npwp');
            $table->string('verification_status', 20)->default('VERIFIED')->after('status');
            $table->foreignId('created_by')->nullable()->after('verification_status')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');

            $table->index('normalized_name');
            $table->index('npwp');
            $table->index('verification_status');
        });

        DB::table('companies')->select(['id', 'name'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                DB::table('companies')->where('id', $row->id)->update([
                    'normalized_name' => Company::normalizeName((string) $row->name),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['normalized_name']);
            $table->dropIndex(['npwp']);
            $table->dropIndex(['verification_status']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['npwp', 'normalized_name', 'verification_status', 'verified_at']);
        });
    }
};
