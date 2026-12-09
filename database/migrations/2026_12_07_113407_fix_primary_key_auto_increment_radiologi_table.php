<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $column = DB::selectOne(
            "SHOW COLUMNS FROM radiologi LIKE 'id_radiologi'"
        );

        $primary = DB::selectOne(
            "SHOW KEYS FROM radiologi WHERE Key_name = 'PRIMARY'"
        );

        if ($column && !str_contains($column->Extra, 'auto_increment')) {
            DB::statement("
                ALTER TABLE radiologi
                MODIFY id_radiologi INT(20) NOT NULL AUTO_INCREMENT
            ");
        }

        if (!$primary) {
            DB::statement("
                ALTER TABLE radiologi
                ADD PRIMARY KEY (id_radiologi)
            ");
        }
    }

    public function down(): void
    {
        // Tidak membatalkan struktur radiologi yang sudah diperbaiki.
    }
};
