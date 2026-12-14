<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE qc_records MODIFY hasil_close_call VARCHAR(100) NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE qc_records MODIFY hasil_close_call VARCHAR(30) NULL");
    }
};