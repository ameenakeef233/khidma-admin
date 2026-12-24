<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activity', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_id');
            $table->string('module');
            $table->string('record_id');
            $table->string('action');
            $table->text('reason')->nullable();
            $table->json('before_state');
            $table->json('after_state');
            $table->timestampTz('created_at');
            $table->index(['module', 'record_id']);
        });
        Schema::create('admin_report_reviews', function (Blueprint $table): void {
            $table->uuid('report_id')->primary();
            $table->string('status');
            $table->string('reviewed_by');
            $table->text('resolution_note');
            $table->timestampTz('reviewed_at');
        });
        if (DB::getDriverName() === 'pgsql') {
            foreach (['admin_activity', 'admin_report_reviews'] as $table) {
                DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
                DB::statement("REVOKE ALL ON TABLE {$table} FROM PUBLIC, anon, authenticated");
            }
            DB::statement('REVOKE ALL ON SEQUENCE admin_activity_id_seq FROM PUBLIC, anon, authenticated');
            foreach (['users', 'migrations'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
                    DB::statement("REVOKE ALL ON TABLE {$table} FROM PUBLIC, anon, authenticated");
                    $sequence = DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS name', [$table, 'id']);
                    if ($sequence?->name) {
                        DB::statement('REVOKE ALL ON SEQUENCE '.DB::getQueryGrammar()->wrapTable($sequence->name).' FROM PUBLIC, anon, authenticated');
                    }
                }
            }

        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_report_reviews');
        Schema::dropIfExists('admin_activity');
    }
};
