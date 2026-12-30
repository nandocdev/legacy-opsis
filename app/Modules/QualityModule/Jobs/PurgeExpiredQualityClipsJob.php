<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Jobs;

use App\Modules\FilesystemModule\Actions\DeleteFileSystemItemAction;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Shared\Contracts\Audit\AuditWriterInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class PurgeExpiredQualityClipsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @return array{purged: int}
     */
    public function handle(DeleteFileSystemItemAction $deleteFile): array
    {
        $purged = 0;

        ManualInteraction::query()
            ->whereNotNull('file_id')
            ->whereNotNull('retention_until')
            ->where('retention_until', '<', now()->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($expired) use ($deleteFile, &$purged) {
                foreach ($expired as $manual) {
                    DB::transaction(function () use ($manual, $deleteFile, &$purged) {
                        $file = $manual->file;

                        $manual->update(['file_id' => null]);

                        if ($file !== null) {
                            $deleteFile->execute($file);
                        }

                        app(AuditWriterInterface::class)->log($manual->fresh(), 'purged');
                        $purged++;
                    });
                }
            });

        return ['purged' => $purged];
    }
}
