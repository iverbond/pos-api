<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\SyncRequest;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SyncController extends Controller
{
    public function __construct(
        private SyncService $syncService
    ) {}

    /**
     * Synchronize data from client.
     */
    public function sync(SyncRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $deviceId = $request->validated()['device_id'];
            $data = $request->validated();
            
            $result = $this->syncService->sync($data, $userId, $deviceId);
            
            return ApiResponse::success($result, 'Synchronisation réussie');
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Erreur lors de la synchronisation: ' . $e->getMessage(),
                [],
                500
            );
        }
    }
}
