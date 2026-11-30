<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\CreateFeedbackDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Events\FeedbackAdded;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Feedback;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class StoreFeedbackAction
{
    public function execute(CreateFeedbackDTO $dto): Feedback
    {
        return DB::transaction(function () use ($dto) {
            $actor = $this->resolveActor($dto->created_by);

            $evaluation = Evaluation::query()
                ->visibleTo($actor)
                ->findOrFail($dto->evaluation_id);

            Gate::forUser($actor)->authorize('create', [Feedback::class, $evaluation]);

            if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new \InvalidArgumentException('El feedback solo aplica a evaluaciones operativas.');
            }

            $feedback = Feedback::create([
                'evaluation_id' => $dto->evaluation_id,
                'obsfeed' => $dto->obsfeed,
                'created_by' => $dto->created_by,
            ]);

            $evaluation->update([
                'feedback_status' => FeedbackStatus::Delivered,
            ]);

            DB::afterCommit(static fn () => FeedbackAdded::dispatch($feedback));

            return $feedback;
        });
    }

    private function resolveActor(int $userId): User
    {
        $actor = auth()->user();

        if ($actor !== null && (int) $actor->id !== $userId) {
            throw new AuthorizationException('El creador no coincide con el usuario autenticado.');
        }

        return $actor ?? User::findOrFail($userId);
    }
}
