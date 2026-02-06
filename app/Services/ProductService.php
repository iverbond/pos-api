<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    public function __construct(
        private ProductRepository $repository
    ) {}

    /**
     * Get all products for a user.
     */
    public function getAllForUser(string $userId, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->getAllForUser($userId, $filters);
    }

    /**
     * Get a product by ID for a user.
     */
    public function getByIdForUser(string $id, string $userId): ?Product
    {
        return $this->repository->getByIdForUser($id, $userId);
    }

    /**
     * Create a new product.
     */
    public function create(array $data, string $userId): Product
    {
        $data['user_id'] = $userId;
        return $this->repository->create($data);
    }

    /**
     * Update a product.
     */
    public function update(Product $product, array $data): Product
    {
        return $this->repository->update($product, $data);
    }

    /**
     * Delete a product.
     */
    public function delete(Product $product): bool
    {
        return $this->repository->delete($product);
    }

    /**
     * Check if product has sufficient stock.
     */
    public function hasStock(Product $product, int $quantity): bool
    {
        return $product->stock >= $quantity;
    }

    /**
     * Decrement product stock.
     */
    public function decrementStock(Product $product, int $quantity): Product
    {
        $product->decrement('stock', $quantity);
        $product->sync_at = now();
        $product->save();
        return $product->fresh();
    }

    /**
     * Increment product stock.
     */
    public function incrementStock(Product $product, int $quantity): Product
    {
        $product->increment('stock', $quantity);
        $product->sync_at = now();
        $product->save();
        return $product->fresh();
    }
}
