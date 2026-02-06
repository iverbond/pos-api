<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Repositories\SaleRepository;
use App\Services\ProductService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        private SaleRepository $repository,
        private ProductService $productService
    ) {}

    /**
     * Get all sales for a user.
     */
    public function getAllForUser(string $userId, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->getAllForUser($userId, $filters);
    }

    /**
     * Get a sale by ID for a user.
     */
    public function getByIdForUser(string $id, string $userId): ?Sale
    {
        return $this->repository->getByIdForUser($id, $userId);
    }

    /**
     * Create a new sale with items.
     */
    public function create(array $data, string $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            // Calculate total
            $total = $this->calculateTotal($items);

            // Validate stock availability
            $this->validateStock($items);

            // Create sale
            $data['user_id'] = $userId;
            $data['total'] = $total;
            $data['status'] = $data['status'] ?? SaleStatus::DRAFT->value;
            $sale = $this->repository->create($data);

            // Create items and decrement stock
            foreach ($items as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);
                
                // Decrement stock only if status is completed
                if ($sale->status === SaleStatus::COMPLETED) {
                    $this->productService->decrementStock($product, $itemData['quantity']);
                }

                $sale->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price' => $product->price,
                ]);
            }

            return $sale->fresh(['items.product']);
        });
    }

    /**
     * Update a sale.
     */
    public function update(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data) {
            $items = $data['items'] ?? null;
            unset($data['items']);

            // If items are provided, recalculate total
            if ($items !== null) {
                $this->validateStock($items);
                $data['total'] = $this->calculateTotal($items);

                // Restore stock from old items if sale was completed
                if ($sale->status === SaleStatus::COMPLETED) {
                    foreach ($sale->items as $oldItem) {
                        $this->productService->incrementStock($oldItem->product, $oldItem->quantity);
                    }
                }

                // Delete old items
                $sale->items()->delete();

                // Create new items and decrement stock
                foreach ($items as $itemData) {
                    $product = Product::findOrFail($itemData['product_id']);
                    
                    if ($sale->status === SaleStatus::COMPLETED || 
                        ($data['status'] ?? $sale->status) === SaleStatus::COMPLETED) {
                        $this->productService->decrementStock($product, $itemData['quantity']);
                    }

                    $sale->items()->create([
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price' => $product->price,
                    ]);
                }
            }

            // Update status
            if (isset($data['status'])) {
                $oldStatus = $sale->status;
                $newStatus = SaleStatus::from($data['status']);

                // If changing from draft to completed, decrement stock
                if ($oldStatus === SaleStatus::DRAFT && $newStatus === SaleStatus::COMPLETED) {
                    foreach ($sale->items as $item) {
                        $this->productService->decrementStock($item->product, $item->quantity);
                    }
                }

                // If changing from completed to draft/cancelled, restore stock
                if ($oldStatus === SaleStatus::COMPLETED && 
                    in_array($newStatus, [SaleStatus::DRAFT, SaleStatus::CANCELLED])) {
                    foreach ($sale->items as $item) {
                        $this->productService->incrementStock($item->product, $item->quantity);
                    }
                }
            }

            return $this->repository->update($sale, $data);
        });
    }

    /**
     * Delete a sale.
     */
    public function delete(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale) {
            // Restore stock if sale was completed
            if ($sale->status === SaleStatus::COMPLETED) {
                foreach ($sale->items as $item) {
                    $this->productService->incrementStock($item->product, $item->quantity);
                }
            }

            return $this->repository->delete($sale);
        });
    }

    /**
     * Calculate total from items.
     */
    private function calculateTotal(array $items): float
    {
        $total = 0;
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $total += $product->price * $item['quantity'];
        }
        return round($total, 2);
    }

    /**
     * Validate stock availability for items.
     */
    private function validateStock(array $items): void
    {
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            if (!$this->productService->hasStock($product, $item['quantity'])) {
                throw new \Exception(
                    "Stock insuffisant pour le produit {$product->name}. Stock disponible: {$product->stock}, demandé: {$item['quantity']}"
                );
            }
        }
    }
}
