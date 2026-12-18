<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE custom_dashboard_layouts (
                user_id bigint PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
                revision bigint NOT NULL CHECK (revision > 0),
                schema_version smallint NOT NULL CHECK (schema_version > 0),
                widgets jsonb NOT NULL CHECK (jsonb_typeof(widgets) = 'array')
            )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_dashboard_layouts');
    }
};
