<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Actions;

use App\Modules\CoreModule\Models\UserOrganizationalScope;
use Illuminate\Support\Facades\DB;

class RevokeOrganizationalScopeAction
{
    public function execute(int $scopeId, ?int $revokedBy = null, ?string $reason = null): UserOrganizationalScope
    {
        return DB::transaction(function () use ($scopeId, $revokedBy, $reason): UserOrganizationalScope {
            $scope = UserOrganizationalScope::query()->lockForUpdate()->findOrFail($scopeId);

            if ($scope->revoked_at !== null) {
                return $scope;
            }

            $payload = [
                'revoked_by' => $revokedBy,
                'revoked_at' => now(),
            ];

            if ($reason !== null && trim($reason) !== '') {
                $payload['reason'] = trim($reason);
            }

            $scope->update($payload);

            return $scope;
        });
    }
}
