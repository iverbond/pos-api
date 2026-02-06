<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Http\Resources\SaleResource;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SaleController extends Controller
{
    public function __construct(
        private SaleService $saleService
    ) {}

    /**
     * Display a listing of sales.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $filters = $request->only(['status', 'client_id', 'per_page']);
        
        $sales = $this->saleService->getAllForUser($userId, $filters);
        
        return ApiResponse::success([
            'sales' => SaleResource::collection($sales->items()),
            'pagination' => [
                'current_page' => $sales->currentPage(),
                'last_page' => $sales->lastPage(),
                'per_page' => $sales->perPage(),
                'total' => $sales->total(),
            ],
        ]);
    }

    /**
     * Store a newly created sale.
     */
    public function store(StoreSaleRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sale = $this->saleService->create($request->validated(), $userId);
            
            return ApiResponse::success(
                new SaleResource($sale->load('items.product')),
                'Vente créée avec succès',
                201
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                $e->getMessage(),
                [],
                400
            );
        }
    }

    /**
     * Display the specified sale.
     */
    public function show(string $id): JsonResponse
    {
        $userId = Auth::id();
        $sale = $this->saleService->getByIdForUser($id, $userId);
        
        if (!$sale) {
            return ApiResponse::error(
                'Vente non trouvée',
                [],
                404
            );
        }
        
        return ApiResponse::success(new SaleResource($sale));
    }

    /**
     * Update the specified sale.
     */
    public function update(UpdateSaleRequest $request, string $id): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sale = $this->saleService->getByIdForUser($id, $userId);
            
            if (!$sale) {
                return ApiResponse::error(
                    'Vente non trouvée',
                    [],
                    404
                );
            }
            
            $sale = $this->saleService->update($sale, $request->validated());
            
            return ApiResponse::success(
                new SaleResource($sale),
                'Vente mise à jour avec succès'
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                $e->getMessage(),
                [],
                400
            );
        }
    }

    /**
     * Remove the specified sale.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sale = $this->saleService->getByIdForUser($id, $userId);
            
            if (!$sale) {
                return ApiResponse::error(
                    'Vente non trouvée',
                    [],
                    404
                );
            }
            
            $this->saleService->delete($sale);
            
            return ApiResponse::success(
                [],
                'Vente supprimée avec succès'
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                $e->getMessage(),
                [],
                400
            );
        }
    }
}
