<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository
{
    /**
     * Get all products for a user.
     */
    public function getAllForUser(string $userId, array $filters = []): LengthAwarePaginator
    {
        $query = Product::where('user_id', $userId);

        if (isset($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get a product by ID for a user.
     */
    public function getByIdForUser(string $id, string $userId): ?Product
    {
        return Product::where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Create a new product.
     */
    public function create(array $data): Product
    {
        $data['sync_at'] = now();
        return Product::create($data);
    }

    /**
     * Update a product.
     */
    public function update(Product $product, array $data): Product
    {
        $data['sync_at'] = now();
        $product->update($data);
        return $product->fresh();
    }

    /**
     * Delete (soft delete) a product.
     */
    public function delete(Product $product): bool
    {
        $product->sync_at = now();
        $product->save();
        return $product->delete();
    }

    /**
     * Get products by IDs for sync.
     */
    public function getByIdsForUser(array $ids, string $userId): Collection
    {
        return Product::where('user_id', $userId)
            ->whereIn('id', $ids)
            ->get();
    }

    /**
     * Upsert products for sync.
     */
    public function upsertForSync(array $products, string $userId): void
    {
        foreach ($products as $productData) {
            Product::updateOrCreate(
                [
                    'id' => $productData['id'],
                    'user_id' => $userId,
                ],
                array_merge($productData, [
                    'user_id' => $userId,
                    'sync_at' => now(),
                ])
            );
        }
    }
}
