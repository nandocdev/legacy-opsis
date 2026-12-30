<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLinkChallenge;
use App\Shared\Contracts\Audit\AuditWriterInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

final class AdminUnlinkChannelAccountAction
{
    public function execute(int $accountId): NotificationChannelAccount
    {
        Gate::authorize('admin.system');

        return DB::transaction(function () use ($accountId) {
            /** @var NotificationChannelAccount $account */
            $account = NotificationChannelAccount::query()
                ->with('user:id,name,email')
                ->lockForUpdate()
                ->findOrFail($accountId);

            if (! $account->is_active) {
                throw new RuntimeException('La vinculación ya se encuentra inactiva.');
            }

            $before = [
                'is_active' => $account->is_active,
                'is_verified' => $account->is_verified,
                'external_user_id' => $account->external_user_id,
                'external_email' => $account->external_email,
                'linked_at' => $account->linked_at?->toIso8601String(),
                'verified_at' => $account->verified_at?->toIso8601String(),
                'unlinked_at' => $account->unlinked_at?->toIso8601String(),
            ];

            $account->forceFill([
                'is_active' => false,
                'unlinked_at' => now(),
            ])->save();

            NotificationLinkChallenge::query()
                ->where('user_id', $account->user_id)
                ->where('channel', $account->channel)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $after = [
                'is_active' => $account->is_active,
                'is_verified' => $account->is_verified,
                'external_user_id' => $account->external_user_id,
                'external_email' => $account->external_email,
                'linked_at' => $account->linked_at?->toIso8601String(),
                'verified_at' => $account->verified_at?->toIso8601String(),
                'unlinked_at' => $account->unlinked_at?->toIso8601String(),
            ];

            $actor = auth()->user();

            app(AuditWriterInterface::class)->record([
                'entity_type' => NotificationChannelAccount::class,
                'entity_id' => (string) $account->id,
                'action' => 'admin_unlinked',
                'before' => $before,
                'after' => $after,
                'ip_address' => request()?->ip(),
                'user_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'actor_email' => $actor?->email,
            ]);

            return $account;
        });
    }
}
