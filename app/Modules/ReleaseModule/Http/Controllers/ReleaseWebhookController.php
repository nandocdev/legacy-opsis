<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Http\Controllers;

use App\Modules\ReleaseModule\Actions\CreateReleaseAnnouncementAction;
use App\Modules\ReleaseModule\DTOs\ReleaseAnnouncementDTO;
use App\Modules\ReleaseModule\Http\Requests\StoreReleaseWebhookRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ReleaseWebhookController extends Controller
{
    public function __invoke(
        StoreReleaseWebhookRequest $request,
        CreateReleaseAnnouncementAction $action,
    ): JsonResponse {
        $dto = ReleaseAnnouncementDTO::fromArray($request->validated());
        $release = $action->execute($dto);

        return response()->json([
            'id' => $release->id,
            'version' => $release->version,
            'status' => $release->status->value,
            'commit_sha' => $release->commit_sha,
            'created' => $release->wasRecentlyCreated,
        ], $release->wasRecentlyCreated ? 201 : 200);
    }
}
