<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Hapus tabel Formulir & Survei lama (surveys*)
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('survey_question_logics');
        Schema::dropIfExists('survey_question_validations');
        Schema::dropIfExists('survey_question_options');
        Schema::dropIfExists('survey_questions');
        Schema::dropIfExists('survey_sections');
        Schema::dropIfExists('survey_collaborators');
        Schema::dropIfExists('surveys');
        Schema::enableForeignKeyConstraints();

        // 2. Buat tabel role_tiers jika belum ada
        if (!Schema::hasTable('role_tiers')) {
            Schema::create('role_tiers', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->string('nama_tier', 50);
            });
        }

        // Seed 4 role tiers default
        $defaultTiers = [
            ['id' => 1, 'nama_tier' => 'Super Admin'],
            ['id' => 2, 'nama_tier' => 'Admin'],
            ['id' => 3, 'nama_tier' => 'Supervisor'],
            ['id' => 4, 'nama_tier' => 'Operator'],
        ];

        foreach ($defaultTiers as $tier) {
            DB::table('role_tiers')->updateOrInsert(
                ['id' => $tier['id']],
                ['nama_tier' => $tier['nama_tier']]
            );
        }

        // 3. Tambahkan kolom role_tier_id pada tabel roles jika belum ada
        if (Schema::hasTable('roles') && !Schema::hasColumn('roles', 'role_tier_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->integer('role_tier_id')->nullable()->after('guard_name');
            });
        }

        // Mapping otomatis role_tier_id untuk role yang belum punya tier
        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'role_tier_id')) {
            $roles = DB::table('roles')->whereNull('role_tier_id')->get(['id', 'name']);
            foreach ($roles as $role) {
                $name = strtolower($role->name);
                if (str_contains($name, 'super admin')) {
                    $tierId = 1;
                } elseif (str_contains($name, 'admin')) {
                    $tierId = 2;
                } elseif (
                    str_contains($name, 'supervisor') ||
                    str_contains($name, 'supervis') ||
                    str_contains($name, 'supervios') ||
                    str_contains($name, 'kepala') ||
                    str_contains($name, 'kasubsi') ||
                    str_contains($name, 'kasi') ||
                    str_contains($name, 'koordinator') ||
                    str_contains($name, 'manager') ||
                    str_contains($name, 'penyelia')
                ) {
                    $tierId = 3;
                } else {
                    $tierId = 4;
                }

                DB::table('roles')->where('id', $role->id)->update(['role_tier_id' => $tierId]);
            }
        }

        // 4. Buat tabel master_surveis
        if (!Schema::hasTable('master_surveis')) {
            Schema::create('master_surveis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('judul');
                $table->text('deskripsi')->nullable();
                $table->enum('batas_pengisian', ['sekali', 'berkali_kali'])->default('sekali');
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->foreignId('channel_id')->nullable()->constrained('channels')->cascadeOnDelete();
                $table->json('target_roles')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 5. Buat tabel pertanyaan_surveis
        if (!Schema::hasTable('pertanyaan_surveis')) {
            Schema::create('pertanyaan_surveis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('survei_id')->constrained('master_surveis')->cascadeOnDelete();
                $table->text('teks_pertanyaan');
                $table->string('tipe_jawaban', 50);
                $table->json('opsi_pilihan')->nullable();
                $table->boolean('wajib_diisi')->default(true);
                $table->integer('urutan')->default(1);
                $table->timestamps();
            });
        }

        // 6. Buat tabel respon_surveis
        if (!Schema::hasTable('respon_surveis')) {
            Schema::create('respon_surveis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('survei_id')->constrained('master_surveis')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('upt_id')->nullable()->constrained('upts')->nullOnDelete();
                $table->json('jawaban');
                $table->integer('total_skor')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respon_surveis');
        Schema::dropIfExists('pertanyaan_surveis');
        Schema::dropIfExists('master_surveis');

        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'role_tier_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('role_tier_id');
            });
        }

        Schema::dropIfExists('role_tiers');
    }
};
