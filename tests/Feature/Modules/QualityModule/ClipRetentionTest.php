<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Actions\DeleteFileSystemItemAction;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\QualityModule\Actions\Interactions\UpdateManualInteractionRetentionAction;
use App\Modules\QualityModule\Jobs\PurgeExpiredQualityClipsJob;
use App\Modules\QualityModule\Models\ManualInteraction;

function retentionFile(User $owner, string $name = 'clip.mp4'): File
{
    return File::create([
        'user_id' => $owner->id,
        'name' => $name,
        'original_name' => $name,
        'path' => 'qa/'.$name,
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
        'is_public' => false,
    ]);
}

function retentionManual(File $file, User $extractor, ?string $retention): ManualInteraction
{
    return ManualInteraction::create([
        'file_id' => $file->id,
        'source_file_path' => 'OBS/sesion',
        'source_time_range' => '00:00:10-00:01:10',
        'clip_duration_seconds' => 60,
        'clip_checksum' => hash('sha256', uniqid('ret', true)),
        'extracted_by_user_id' => $extractor->id,
        'extracted_at' => now(),
        'data_classification' => 'confidential',
        'retention_until' => $retention,
    ]);
}

it('purga clips vencidos y conserva vigentes y sin retención', function () {
    $owner = User::factory()->create();

    $expired = retentionManual(retentionFile($owner, 'old.mp4'), $owner, now()->subDay()->toDateString());
    $current = retentionManual(retentionFile($owner, 'new.mp4'), $owner, now()->addDays(30)->toDateString());
    $noRetention = retentionManual(retentionFile($owner, 'keep.mp4'), $owner, null);

    $result = app(PurgeExpiredQualityClipsJob::class)->handle(app()->make(DeleteFileSystemItemAction::class));

    expect($result['purged'])->toBe(1)
        ->and($expired->fresh()->file_id)->toBeNull()
        ->and(File::whereKey($expired->getOriginal('file_id') ?? 0)->exists())->toBeFalse()
        ->and($current->fresh()->file_id)->not->toBeNull()
        ->and($noRetention->fresh()->file_id)->not->toBeNull();
});

it('niega el clip al agente y lo permite al auditor y al extractor', function () {
    $extractor = User::factory()->create();
    $agent = User::factory()->create();
    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $manual = retentionManual(retentionFile($extractor), $extractor, null);

    expect($agent->can('viewClip', $manual))->toBeFalse()
        ->and($auditor->can('viewClip', $manual))->toBeTrue()
        ->and($extractor->can('viewClip', $manual))->toBeTrue();
});

it('actualiza clasificación y retención con auditoría', function () {
    $owner = User::factory()->create();
    $manual = retentionManual(retentionFile($owner), $owner, null);

    $updated = app(UpdateManualInteractionRetentionAction::class)->execute($manual, [
        'data_classification' => 'pii',
        'retention_until' => now()->addDays(90)->toDateString(),
        'consent_reference' => 'CONS-001',
    ]);

    expect($updated->data_classification)->toBe('pii')
        ->and(AuditLog::where('entity_type', ManualInteraction::class)
            ->where('entity_id', $manual->id)
            ->where('action', 'updated')->exists())->toBeTrue();
});

it('rechaza clasificaciones inválidas', function () {
    $owner = User::factory()->create();
    $manual = retentionManual(retentionFile($owner), $owner, null);

    app(UpdateManualInteractionRetentionAction::class)->execute($manual, ['data_classification' => 'top-secret']);
})->throws(InvalidArgumentException::class);
