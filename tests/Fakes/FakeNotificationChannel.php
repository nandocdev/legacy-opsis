<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;

// Canal falso para pruebas: resultado programable + registro de llamadas.
final class FakeNotificationChannel implements NotificationChannelInterface
{
    /** @var array<int, ChannelDeliveryContext> */
    public array $calls = [];

    public function __construct(private ChannelSendResult $result) {}

    public function name(): string
    {
        return 'webex';
    }

    public function requiresLinkedAccount(): bool
    {
        return true;
    }

    public function send(ChannelDeliveryContext $context): ChannelSendResult
    {
        $this->calls[] = $context;

        return $this->result;
    }
}
