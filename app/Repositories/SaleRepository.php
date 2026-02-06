<?php

namespace App\Repositories;

use App\Models\Sale;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class SaleRepository
{
    /**
     * Get all sales for a user.
     */
    public function getAllForUser(string $userId, array $filters = []): LengthAwarePaginator
    {
        $query = Sale::where('user_id', $userId)
            ->with('items.product');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get a sale by ID for a user.
     */
    public function getByIdForUser(string $id, string $userId): ?Sale
    {
        return Sale::where('id', $id)
            ->where('user_id', $userId)
            ->with('items.product')
            ->first();
    }

    /**
     * Create a new sale.
     */
    public function create(array $data): Sale
    {
        $data['sync_at'] = now();
        return Sale::create($data);
    }

    /**
     * Update a sale.
     */
    public function update(Sale $sale, array $data): Sale
    {
        $data['sync_at'] = now();
        $sale->update($data);
        return $sale->fresh(['items.product']);
    }

    /**
     * Delete (soft delete) a sale.
     */
    public function delete(Sale $sale): bool
    {
        $sale->sync_at = now();
        $sale->save();
        return $sale->delete();
    }

    /**
     * Get sales by IDs for sync.
     */
    public function getByIdsForUser(array $ids, string $userId): Collection
    {
        return Sale::where('user_id', $userId)
            ->whereIn('id', $ids)
            ->with('items')
            ->get();
    }

    /**
     * Upsert sales for sync.
     */
    public function upsertForSync(array $sales, string $userId): void
    {
        foreach ($sales as $saleData) {
            $items = $saleData['items'] ?? [];
            unset($saleData['items']);

            $sale = Sale::updateOrCreate(
                [
                    'id' => $saleData['id'],
                    'user_id' => $userId,
                ],
                array_merge($saleData, [
                    'user_id' => $userId,
                    'sync_at' => now(),
                ])
            );

            // Sync items
            if (!empty($items)) {
                $sale->items()->delete();
                foreach ($items as $itemData) {
                    $sale->items()->create($itemData);
                }
            }
        }
    }
}
