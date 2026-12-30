<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\ReleaseModule\Enums\ReleaseChangeType;
use App\Modules\ReleaseModule\Enums\ReleaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReleaseAnnouncement extends Model
{
    protected $table = 'release_announcements';

    protected $fillable = [
        'version',
        'title',
        'summary',
        'changes',
        'commit_sha',
        'previous_sha',
        'status',
        'published_by',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'status' => ReleaseStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<UserReleaseView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(UserReleaseView::class, 'release_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ReleaseStatus::Published->value)
            ->whereNotNull('published_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUnviewedBy(Builder $query, int $userId): Builder
    {
        return $query->whereDoesntHave('views', function (Builder $viewQuery) use ($userId): void {
            $viewQuery->where('user_id', $userId);
        });
    }

    /**
     * @return array<string, array<int, array{type: string, title: string, description?: string|null, module?: string|null, pr_number?: int|null}>>
     */
    public function groupedChanges(bool $includeTechnical = false): array
    {
        $grouped = [];
        $items = $this->getAttribute('changes');

        foreach (is_array($items) ? $items : [] as $change) {
            if (! is_array($change)) {
                continue;
            }

            $type = ReleaseChangeType::tryFrom((string) ($change['type'] ?? '')) ?? ReleaseChangeType::Improvement;

            if (! $includeTechnical && ! $type->isUserVisible()) {
                continue;
            }

            $grouped[$type->value][] = $change;
        }

        return $grouped;
    }

    /**
     * @return array<string, int>
     */
    public function visibleChangeCounts(): array
    {
        $counts = [];

        foreach ($this->groupedChanges(false) as $type => $items) {
            $counts[$type] = count($items);
        }

        return $counts;
    }

    public function isPublished(): bool
    {
        return $this->status === ReleaseStatus::Published;
    }
}
