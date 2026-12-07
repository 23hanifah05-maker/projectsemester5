<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buat tabel cadangan agar perubahan bisa di-rollback.
        Schema::create('backup_user_dokter_20261207', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->primary();
            $table->string('username');
            $table->string('password');
        });

        $dokter = [
            7 => [
                'username' => 'dr. Ratna Wijayanti',
                'password' => '$2y$12$9YZk86tt8.XGct8oypEkieLlBH7koO.Zdbw7RawmdsEoUJ/XEDtNq',
            ],
            8 => [
                'username' => 'dr. Aditya Iqbal M',
                'password' => '$2y$12$gsxWxrtibn/stRzwVhgs1.CoY2gIzi98Sjo1SbjHhHIYZIW.FsQIO',
            ],
            9 => [
                'username' => 'dr. Bagus Fitriadi',
                'password' => '$2y$12$5OUIDxy55wyQsW9ItgamQO9PWhC/R9NDX4vHKOTfQyRbnVrONO8Aq',
            ],
            10 => [
                'username' => 'dr. Devi Anggraeni P',
                'password' => '$2y$12$vGyNx/4nHscoVj6kU606Ue5XGSsEE2LF9UFBzi1gtbd297n8BUcAO',
            ],
            11 => [
                'username' => 'dr. Ichwanul Aminin, Sp.Rad',
                'password' => '$2y$12$jYyoUAnUGNry4LkxNcAMMeuIyxipHQ9hfKer0hjHzJ/OA9KI.TtgW',
            ],
        ];

        foreach ($dokter as $id => $data) {
            $user = DB::table('user')
                ->where('id_user', $id)
                ->first();

            if (!$user) {
                throw new RuntimeException(
                    "Akun dokter dengan ID {$id} tidak ditemukan."
                );
            }

            // Simpan data lama untuk kebutuhan rollback.
            DB::table('backup_user_dokter_20261207')->insert([
                'id_user' => $id,
                'username' => $user->username,
                'password' => $user->password,
            ]);

            // Perbarui username dan password.
            DB::table('user')
                ->where('id_user', $id)
                ->update([
                    'username' => $data['username'],
                    'password' => $data['password'],
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('backup_user_dokter_20261207')) {
            return;
        }

        // Kembalikan username dan password sebelumnya.
        $backup = DB::table('backup_user_dokter_20261207')->get();

        foreach ($backup as $user) {
            DB::table('user')
                ->where('id_user', $user->id_user)
                ->update([
                    'username' => $user->username,
                    'password' => $user->password,
                ]);
        }

        Schema::dropIfExists('backup_user_dokter_20261207');
    }
};
