<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\CreateCallRecordAction;
use App\Modules\ConnectModule\DTOs\CallStartDTO;
use Carbon\CarbonImmutable;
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
    $record = app(CreateCallRecordAction::class)->execute(new CallStartDTO(
        ciscoCallId: $payload['call_id'],
        queueName: $payload['queue_name'],
        phoneNumber: $payload['phone_number'],
        ivrStartedAt: CarbonImmutable::parse($payload['timestamp']),
    ));

    echo json_encode([
        'id' => $record->id,
        'created' => $record->wasRecentlyCreated,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
}
