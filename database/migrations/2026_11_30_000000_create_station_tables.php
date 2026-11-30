<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('schema.sql')));
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(App\Models\StationData::KEYS)) as $table) {
            DB::statement('DROP TABLE IF EXISTS "'.$table.'"');
        }
        DB::statement('DROP TABLE IF EXISTS "Admin_Account"');
    }
};
