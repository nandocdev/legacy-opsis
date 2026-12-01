<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use Illuminate\Contracts\Container\BindingResolutionException;

// Mapa nombre → implementación. Añadir un canal no toca dispatcher ni Job:
// basta implementar el contrato y registrarlo en el provider.
class NotificationChannelRegistry
{
    /** @var array<string, class-string<NotificationChannelInterface>> */
    private array $channels = [];

    /**
     * @param  class-string<NotificationChannelInterface>  $channelClass
     */
    public function register(string $name, string $channelClass): void
    {
        $this->channels[$name] = $channelClass;
    }

    public function resolve(string $channel): ?NotificationChannelInterface
    {
        $class = $this->channels[$channel] ?? null;

        if ($class === null) {
            return null;
        }

        try {
            $instance = app($class);
        } catch (BindingResolutionException) {
            return null;
        }

        return $instance instanceof NotificationChannelInterface ? $instance : null;
    }

    /**
     * @return array<string>
     */
    public function registered(): array
    {
        return array_keys($this->channels);
    }
}
