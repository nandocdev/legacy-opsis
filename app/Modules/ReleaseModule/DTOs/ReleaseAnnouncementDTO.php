<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\DTOs;

use App\Modules\ReleaseModule\Enums\ReleaseChangeType;
use App\Modules\ReleaseModule\Enums\ReleaseStatus;

final readonly class ReleaseAnnouncementDTO
{
    /**
     * @param  array<int, array{type: string, title: string, description?: string|null, module?: string|null, pr_number?: int|null}>  $changes
     */
    public function __construct(
        public string $version,
        public string $title,
        public ?string $summary,
        public array $changes,
        public string $commitSha,
        public ?string $previousSha = null,
        public ReleaseStatus $status = ReleaseStatus::Draft,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $validTypes = array_map(
            static fn (ReleaseChangeType $type): string => $type->value,
            ReleaseChangeType::cases(),
        );

        $normalizedChanges = [];

        foreach ($data['changes'] ?? [] as $change) {
            if (! is_array($change)) {
                continue;
            }

            $type = (string) ($change['type'] ?? ReleaseChangeType::Improvement->value);
            if (! in_array($type, $validTypes, true)) {
                $type = ReleaseChangeType::Improvement->value;
            }

            $title = trim((string) ($change['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $normalizedChanges[] = [
                'type' => $type,
                'title' => $title,
                'description' => isset($change['description']) ? trim((string) $change['description']) : null,
                'module' => isset($change['module']) ? trim((string) $change['module']) : null,
                'pr_number' => isset($change['pr_number']) ? (int) $change['pr_number'] : null,
            ];
        }

        return new self(
            version: trim((string) $data['version']),
            title: trim((string) $data['title']),
            summary: isset($data['summary']) ? trim((string) $data['summary']) : null,
            changes: $normalizedChanges,
            commitSha: trim((string) $data['commit_sha']),
            previousSha: isset($data['previous_sha']) ? trim((string) $data['previous_sha']) : null,
            status: ReleaseStatus::Draft,
        );
    }
}
