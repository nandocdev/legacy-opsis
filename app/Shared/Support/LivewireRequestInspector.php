<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\Request;

/**
 * Inspecciona solicitudes de actualización Livewire sin confiar en el Referer
 * ni en parámetros manipulables por el cliente.
 */
final class LivewireRequestInspector
{
    public static function isUpdateRequest(Request $request): bool
    {
        if ($request->hasHeader('X-Livewire')) {
            return true;
        }

        return $request->isMethod('POST') && str_ends_with($request->path(), '/update')
            && str_contains($request->path(), 'livewire');
    }

    /**
     * @return list<string>
     */
    public static function componentNames(Request $request): array
    {
        $components = $request->input('components');

        if (! is_array($components)) {
            return [];
        }

        $names = [];

        foreach ($components as $component) {
            $snapshot = is_array($component) ? ($component['snapshot'] ?? null) : null;

            if (is_string($snapshot)) {
                $snapshot = json_decode($snapshot, true);
            }

            $name = is_array($snapshot) ? ($snapshot['memo']['name'] ?? null) : null;

            if (is_string($name) && $name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $allowedComponents
     */
    public static function targetsOnly(Request $request, array $allowedComponents): bool
    {
        $names = self::componentNames($request);

        if ($names === []) {
            return false;
        }

        foreach ($names as $name) {
            if (! in_array($name, $allowedComponents, true)) {
                return false;
            }
        }

        return true;
    }
}
