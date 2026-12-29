<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Actions\ImportForecastAction;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$payloadJson, $readyFile, $goFile] = array_slice($argv, 1, 3);
$payload = json_decode($payloadJson, true, flags: JSON_THROW_ON_ERROR);

touch($readyFile);

$deadline = microtime(true) + 10;
while (! file_exists($goFile) && microtime(true) < $deadline) {
    usleep(1000);
}

try {
    $version = app(ImportForecastAction::class)->execute(
        groupName: $payload['group_name'],
        groupType: $payload['group_type'],
        referenceId: $payload['reference_id'],
        versionName: $payload['version_name'],
        userId: null,
        intervals: [[
            'interval_start' => '2026-12-29 10:00:00',
            'interval_end' => '2026-12-29 10:15:00',
            'call_volume' => 5,
            'talk_time_seconds' => 300,
            'aht_seconds' => 60.0,
            'staff_required' => 0.33,
        ]],
    );

    echo json_encode([
        'version_id' => $version->id,
        'version_number' => $version->version_number,
        'group_id' => $version->forecast_group_id,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
}
