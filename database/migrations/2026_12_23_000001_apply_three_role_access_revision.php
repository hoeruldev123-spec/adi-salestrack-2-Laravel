<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi hak akses menjadi tiga role (Admin, Sales, Manager Sales) beserta
 * tabel untuk validasi transaksi, impor data historis, target penjualan,
 * publikasi prediksi, riwayat aktivitas, dan konfigurasi sistem.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Aman dijalankan ulang: MySQL tidak membatalkan CREATE/ALTER TABLE saat
        // migrasi gagal di tengah jalan, jadi langkah yang sudah jadi dilewati.
        $this->createTable('sales_imports', ['id', 'user_id', 'file_name', 'total_rows', 'success_rows', 'failed_rows', 'status', 'created_at', 'updated_at'], function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_name');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->string('status', 20)->default('COMPLETED');
            $table->timestamps();
        });

        $isNewValidation = ! Schema::hasColumn('sales_transactions', 'validation_status');

        $this->addColumn('sales_transactions', 'validation_status', fn (Blueprint $table) => $table->string('validation_status', 20)->default('PENDING')->after('status')->index());
        $this->addColumn('sales_transactions', 'validation_note', fn (Blueprint $table) => $table->string('validation_note', 500)->nullable()->after('validation_status'));
        $this->addColumn('sales_transactions', 'validated_by', fn (Blueprint $table) => $table->foreignId('validated_by')->nullable()->after('validation_note')->constrained('users')->nullOnDelete());
        $this->addColumn('sales_transactions', 'validated_at', fn (Blueprint $table) => $table->timestamp('validated_at')->nullable()->after('validated_by'));
        $this->addColumn('sales_transactions', 'import_id', fn (Blueprint $table) => $table->foreignId('import_id')->nullable()->after('validated_at')->constrained('sales_imports')->nullOnDelete());

        // Transaksi yang sudah ada sebelum fitur validasi dianggap sah, supaya
        // angka dashboard, forecast, dan MAPE tidak berubah.
        if ($isNewValidation) {
            DB::table('sales_transactions')->update([
                'validation_status' => 'VALIDATED',
                'validated_at' => now(),
            ]);
        }

        $this->createTable('sales_targets', ['id', 'user_id', 'year', 'target_amount', 'created_by', 'created_at', 'updated_at'], function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('target_amount', 18, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'year']);
        });

        $this->addColumn('forecast_runs', 'published_at', fn (Blueprint $table) => $table->timestamp('published_at')->nullable()->index());
        $this->addColumn('forecast_runs', 'published_by', fn (Blueprint $table) => $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete());

        $this->createTable('user_activity_logs', ['id', 'user_id', 'action', 'module', 'subject_type', 'subject_id', 'description', 'ip_address', 'created_at'], function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->string('module', 50)->index();
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 500);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        $this->createTable('system_settings', ['id', 'key', 'value', 'description', 'updated_by', 'created_at', 'updated_at'], function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('value', 500)->nullable();
            $table->string('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->removeManagementRole();
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('user_activity_logs');

        Schema::table('forecast_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_by');
            $table->dropIndex(['published_at']);
            $table->dropColumn('published_at');
        });

        Schema::dropIfExists('sales_targets');

        Schema::table('sales_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('import_id');
            $table->dropConstrainedForeignId('validated_by');
            $table->dropIndex(['validation_status']);
            $table->dropColumn(['validation_status', 'validation_note', 'validated_at']);
        });

        Schema::dropIfExists('sales_imports');
    }

    /**
     * Membuat tabel baru. Tabel bernama sama dengan struktur berbeda (sisa versi
     * lama yang migrasinya sudah tidak ada) tidak dihapus, tetapi diganti namanya
     * menjadi "<nama>_lama" supaya datanya tetap tersimpan.
     *
     * @param  list<string>  $columns
     */
    private function createTable(string $name, array $columns, Closure $definition): void
    {
        if (Schema::hasTable($name)) {
            $existing = Schema::getColumnListing($name);

            if (array_diff($columns, $existing) === [] && array_diff($existing, $columns) === []) {
                return;
            }

            $backup = $name.'_lama';

            for ($i = 2; Schema::hasTable($backup); $i++) {
                $backup = $name.'_lama_'.$i;
            }

            // Nama foreign key berlaku untuk satu database, jadi harus dilepas
            // dulu agar tidak bentrok dengan foreign key tabel yang baru.
            $foreignKeys = array_filter(array_column(Schema::getForeignKeys($name), 'name'));

            if ($foreignKeys !== []) {
                Schema::table($name, function (Blueprint $table) use ($foreignKeys) {
                    foreach ($foreignKeys as $foreignKey) {
                        $table->dropForeign($foreignKey);
                    }
                });
            }

            Schema::rename($name, $backup);
        }

        Schema::create($name, $definition);
    }

    private function addColumn(string $table, string $column, Closure $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, function (Blueprint $blueprint) use ($definition) {
                $definition($blueprint);
            });
        }
    }

    /**
     * Role MANAGEMENT dihapus. Akunnya tidak ikut terhapus: dipindahkan ke
     * Manager Sales dalam keadaan nonaktif, supaya Admin yang memutuskan
     * apakah akun itu diaktifkan lagi atau diganti rolenya.
     */
    private function removeManagementRole(): void
    {
        $managementId = DB::table('roles')->where('name', 'MANAGEMENT')->value('id');

        if (! $managementId) {
            return;
        }

        $userIds = DB::table('users')->where('role_id', $managementId)->pluck('id');

        if ($userIds->isNotEmpty()) {
            $managerId = DB::table('roles')->where('name', 'SALES_MANAGER')->value('id')
                ?? DB::table('roles')->insertGetId([
                    'name' => 'SALES_MANAGER',
                    'description' => 'Manager Sales',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('users')->whereIn('id', $userIds)->update([
                'role_id' => $managerId,
                'status' => 'INACTIVE',
            ]);

            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->whereIn('tokenable_id', $userIds)
                ->delete();
        }

        DB::table('roles')->where('id', $managementId)->delete();
    }
};
