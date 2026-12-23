<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Event store tables are PostgreSQL-specific (triggers/functions).
     */
    protected $connection = 'pgsql';

    /**
     * Only run this PostgreSQL-specific migration against a PostgreSQL default
     * connection. Isolated SQLite test runs skip it; PostgreSQL runtime and
     * Event Store integration tests continue to use the explicit pgsql connection.
     */
    public function shouldRun(): bool
    {
        return config('database.default') === 'pgsql';
    }

    public function up(): void
    {
        Schema::connection('pgsql')->create('event_store_streams', function (Blueprint $table): void {
            $table->string('stream_key', 512)->primary();
            $table->string('category', 100);
            $table->string('stream_id', 255);
            $table->unsignedBigInteger('current_version')->default(0);
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');

            $table->unique(['category', 'stream_id'], 'event_store_streams_identity_unique');
        });

        Schema::connection('pgsql')->create('event_store_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('event_id', 64)->unique();
            $table->string('stream_key', 512);
            $table->unsignedBigInteger('stream_version');
            $table->string('event_type', 128);
            $table->json('payload');
            $table->json('metadata');
            $table->timestampTz('occurred_at');
            $table->timestampTz('recorded_at');

            $table->unique(['stream_key', 'stream_version'], 'event_store_events_stream_version_unique');
            $table->foreign('stream_key', 'event_store_events_stream_fk')
                ->references('stream_key')->on('event_store_streams')
                ->onDelete('restrict');
        });

        Schema::connection('pgsql')->create('event_store_idempotency', function (Blueprint $table): void {
            $table->string('idempotency_key', 255)->primary();
            $table->string('stream_key', 512);
            $table->string('command_fingerprint', 64);
            $table->unsignedBigInteger('first_version');
            $table->unsignedBigInteger('last_version');
            $table->json('event_ids');
            $table->timestampTz('recorded_at');

            $table->foreign('stream_key', 'event_store_idempotency_stream_fk')
                ->references('stream_key')->on('event_store_streams')
                ->onDelete('restrict');
        });

        DB::connection('pgsql')->statement(
            'ALTER TABLE public.event_store_streams ADD CONSTRAINT event_store_streams_version_check CHECK (current_version >= 0)',
        );
        DB::connection('pgsql')->statement(
            'ALTER TABLE public.event_store_events ADD CONSTRAINT event_store_events_version_check CHECK (stream_version > 0)',
        );
        DB::connection('pgsql')->statement(
            'ALTER TABLE public.event_store_idempotency ADD CONSTRAINT event_store_idempotency_first_version_check CHECK (first_version > 0)',
        );
        DB::connection('pgsql')->statement(
            'ALTER TABLE public.event_store_idempotency ADD CONSTRAINT event_store_idempotency_last_version_check CHECK (last_version >= first_version)',
        );

        DB::connection('pgsql')->statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.event_store_reject_mutation()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'event store records are immutable'
                    USING ERRCODE = 'integrity_constraint_violation';
            END;
            $$;
            SQL);

        DB::connection('pgsql')->statement(<<<'SQL'
            CREATE TRIGGER event_store_events_immutable
            BEFORE UPDATE OR DELETE ON public.event_store_events
            FOR EACH ROW EXECUTE FUNCTION public.event_store_reject_mutation()
            SQL);

        DB::connection('pgsql')->statement(<<<'SQL'
            CREATE TRIGGER event_store_idempotency_immutable
            BEFORE UPDATE OR DELETE ON public.event_store_idempotency
            FOR EACH ROW EXECUTE FUNCTION public.event_store_reject_mutation()
            SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql')->statement(
            'DROP TRIGGER IF EXISTS event_store_idempotency_immutable ON public.event_store_idempotency',
        );
        DB::connection('pgsql')->statement(
            'DROP TRIGGER IF EXISTS event_store_events_immutable ON public.event_store_events',
        );
        DB::connection('pgsql')->statement(
            'DROP FUNCTION IF EXISTS public.event_store_reject_mutation()',
        );

        Schema::connection('pgsql')->dropIfExists('event_store_idempotency');
        Schema::connection('pgsql')->dropIfExists('event_store_events');
        Schema::connection('pgsql')->dropIfExists('event_store_streams');
    }
};
