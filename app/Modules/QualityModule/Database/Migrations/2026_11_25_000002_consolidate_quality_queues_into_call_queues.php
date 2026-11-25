<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mapeo aprobado de códigos QA históricos a colas reales del Contact Center.
     *
     * @var array<string, string>
     */
    private const QUEUE_MAP = [
        'Farm' => 'CSQ_FARMACIA',
        'CM-Canc' => 'CSQ_CANCELACION_CITAS',
        'CM-Conf' => 'CSQ_CONFIRMACION_CITAS',
        'CONF' => 'CSQ_CONFIRMACION_CITAS',
        'CM-Tr' => 'CSQ_CENTRO_CONTACTO',
        'WEB' => 'CSQ_CENTRO_CONTACTO',
        'AU' => 'CSQ_INFORMACION_GENERAL',
        'CIGESA' => 'CSQ_QUEJAS',
        'Mor' => 'CSQ_Outbound_Cobros',
        'SIPE' => 'CSQ_SIPE',
        'Fact' => 'CSQ_CENTRO_CONTACTO',
    ];

    public function up(): void
    {
        Schema::table('call_queues', function (Blueprint $table) {
            $table->boolean('is_quality_evaluable')->default(false)->after('is_active');
        });

        DB::table('call_queues')
            ->whereIn('name', array_values(array_unique(self::QUEUE_MAP)))
            ->update(['is_quality_evaluable' => true]);

        $this->migrateCriteriaAssignments();
        $this->migrateEvaluations();

        Schema::dropIfExists('quality_queues');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La consolidación de quality_queues en call_queues no es reversible automáticamente. Restaure desde backup.',
        );
    }

    private function migrateCriteriaAssignments(): void
    {
        Schema::table('quality_queue_criteria', function (Blueprint $table) {
            $table->unsignedBigInteger('call_queue_id')->nullable()->after('queue_id');
        });

        $this->backfillQueueIds('quality_queue_criteria');

        $hasUnmapped = DB::table('quality_queue_criteria')->whereNull('call_queue_id')->exists();

        if ($hasUnmapped) {
            throw new RuntimeException(
                'Existen asignaciones de criterios en colas QA sin mapeo a call_queues.',
            );
        }

        // Al fusionar colas (CM-Tr/WEB/Fact -> CENTRO_CONTACTO) pueden quedar
        // criterios repetidos; se conserva el primero antes de recrear el unique.
        DB::statement('
            DELETE FROM quality_queue_criteria a
            USING quality_queue_criteria b
            WHERE a.id > b.id
              AND a.call_queue_id = b.call_queue_id
              AND a.criteria_version_id = b.criteria_version_id
        ');

        Schema::table('quality_queue_criteria', function (Blueprint $table) {
            $table->dropUnique(['queue_id', 'criteria_version_id']);
            $table->dropForeign(['queue_id']);
        });

        Schema::table('quality_queue_criteria', function (Blueprint $table) {
            $table->dropColumn('queue_id');
        });

        Schema::table('quality_queue_criteria', function (Blueprint $table) {
            $table->renameColumn('call_queue_id', 'queue_id');
        });

        Schema::table('quality_queue_criteria', function (Blueprint $table) {
            $table->foreign('queue_id')->references('id')->on('call_queues')->cascadeOnDelete();
            $table->unique(['queue_id', 'criteria_version_id']);
        });
    }

    private function migrateEvaluations(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->unsignedBigInteger('call_queue_id')->nullable()->after('queue_id');
        });

        $this->backfillQueueIds('quality_evaluations');

        $hasUnmapped = DB::table('quality_evaluations')->whereNull('call_queue_id')->exists();

        if ($hasUnmapped) {
            throw new RuntimeException(
                'Existen evaluaciones en colas QA sin mapeo a call_queues.',
            );
        }

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropForeign(['queue_id']);
        });

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropColumn('queue_id');
        });

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->renameColumn('call_queue_id', 'queue_id');
        });

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->foreign('queue_id')->references('id')->on('call_queues');
            $table->index('queue_id');
        });
    }

    private function backfillQueueIds(string $table): void
    {
        foreach (self::QUEUE_MAP as $qaCode => $callQueueName) {
            $callQueueId = DB::table('call_queues')->where('name', $callQueueName)->value('id');

            if (! $callQueueId) {
                continue;
            }

            $qualityQueueIds = DB::table('quality_queues')->where('code', $qaCode)->pluck('id');

            if ($qualityQueueIds->isEmpty()) {
                continue;
            }

            DB::table($table)
                ->whereIn('queue_id', $qualityQueueIds)
                ->update(['call_queue_id' => $callQueueId]);
        }
    }
};
