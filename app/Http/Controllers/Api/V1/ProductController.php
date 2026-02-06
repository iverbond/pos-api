<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService
    ) {}

    /**
     * Display a listing of products.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $filters = $request->only(['search', 'per_page']);
        
        $products = $this->productService->getAllForUser($userId, $filters);
        
        return ApiResponse::success([
            'products' => ProductResource::collection($products->items()),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $userId = Auth::id();
        $product = $this->productService->create($request->validated(), $userId);
        
        return ApiResponse::success(
            new ProductResource($product),
            'Produit créé avec succès',
            201
        );
    }

    /**
     * Display the specified product.
     */
    public function show(string $id): JsonResponse
    {
        $userId = Auth::id();
        $product = $this->productService->getByIdForUser($id, $userId);
        
        if (!$product) {
            return ApiResponse::error(
                'Produit non trouvé',
                [],
                404
            );
        }
        
        return ApiResponse::success(new ProductResource($product));
    }

    /**
     * Update the specified product.
     */
    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $userId = Auth::id();
        $product = $this->productService->getByIdForUser($id, $userId);
        
        if (!$product) {
            return ApiResponse::error(
                'Produit non trouvé',
                [],
                404
            );
        }
        
        $product = $this->productService->update($product, $request->validated());
        
        return ApiResponse::success(
            new ProductResource($product),
            'Produit mis à jour avec succès'
        );
    }

    /**
     * Remove the specified product.
     */
    public function destroy(string $id): JsonResponse
    {
        $userId = Auth::id();
        $product = $this->productService->getByIdForUser($id, $userId);
        
        if (!$product) {
            return ApiResponse::error(
                'Produit non trouvé',
                [],
                404
            );
        }
        
        $this->productService->delete($product);
        
        return ApiResponse::success(
            [],
            'Produit supprimé avec succès'
        );
    }
}
