<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SyncLog;
use App\Repositories\ProductRepository;
use App\Repositories\SaleRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SyncService
{
    public function __construct(
        private ProductRepository $productRepository,
        private SaleRepository $saleRepository
    ) {}

    /**
     * Synchronize data from client.
     */
    public function sync(array $data, string $userId, string $deviceId): array
    {
        return DB::transaction(function () use ($data, $userId, $deviceId) {
            $lastSyncAt = isset($data['last_sync_at']) 
                ? Carbon::parse($data['last_sync_at']) 
                : null;

            $clientProducts = $data['data']['products'] ?? [];
            $clientSales = $data['data']['sales'] ?? [];

            $conflicts = [];
            $serverData = [
                'products' => [],
                'sales' => [],
            ];

            // Sync products
            if (!empty($clientProducts)) {
                $productResult = $this->syncProducts($clientProducts, $userId, $lastSyncAt);
                $serverData['products'] = $productResult['server'];
                if (!empty($productResult['conflicts'])) {
                    $conflicts['products'] = $productResult['conflicts'];
                }
            } else {
                // Return all server products if no client products
                $serverData['products'] = $this->getServerProducts($userId, $lastSyncAt);
            }

            // Sync sales
            if (!empty($clientSales)) {
                $saleResult = $this->syncSales($clientSales, $userId, $lastSyncAt);
                $serverData['sales'] = $saleResult['server'];
                if (!empty($saleResult['conflicts'])) {
                    $conflicts['sales'] = $saleResult['conflicts'];
                }
            } else {
                // Return all server sales if no client sales
                $serverData['sales'] = $this->getServerSales($userId, $lastSyncAt);
            }

            // Log sync
            $this->logSync($userId, $deviceId, now());

            return [
                'data' => $serverData,
                'conflicts' => $conflicts,
                'sync_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Sync products with conflict resolution (latest wins).
     */
    private function syncProducts(array $clientProducts, string $userId, ?Carbon $lastSyncAt): array
    {
        $conflicts = [];
        $serverProducts = [];

        foreach ($clientProducts as $clientProduct) {
            $serverProduct = Product::where('id', $clientProduct['id'])
                ->where('user_id', $userId)
                ->first();

            if ($serverProduct) {
                // Conflict resolution: latest wins
                $clientSyncAt = isset($clientProduct['sync_at']) 
                    ? Carbon::parse($clientProduct['sync_at']) 
                    : null;
                $serverSyncAt = $serverProduct->sync_at;

                if ($clientSyncAt && $serverSyncAt && $clientSyncAt->gt($serverSyncAt)) {
                    // Client is newer, update server
                    $this->productRepository->update($serverProduct, $clientProduct);
                    $conflicts[] = [
                        'id' => $clientProduct['id'],
                        'type' => 'product',
                        'resolution' => 'client_wins',
                    ];
                } elseif ($serverSyncAt && (!$clientSyncAt || $serverSyncAt->gt($clientSyncAt))) {
                    // Server is newer, keep server version
                    $conflicts[] = [
                        'id' => $clientProduct['id'],
                        'type' => 'product',
                        'resolution' => 'server_wins',
                    ];
                } else {
                    // Update if client has data
                    $this->productRepository->update($serverProduct, $clientProduct);
                }
            } else {
                // New product, create it
                $clientProduct['user_id'] = $userId;
                $this->productRepository->create($clientProduct);
            }

            $serverProducts[] = Product::where('id', $clientProduct['id'])
                ->where('user_id', $userId)
                ->first()
                ->toArray();
        }

        return [
            'server' => $serverProducts,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Sync sales with conflict resolution.
     */
    private function syncSales(array $clientSales, string $userId, ?Carbon $lastSyncAt): array
    {
        $conflicts = [];
        $serverSales = [];

        foreach ($clientSales as $clientSale) {
            $serverSale = Sale::where('id', $clientSale['id'])
                ->where('user_id', $userId)
                ->first();

            if ($serverSale) {
                // Conflict resolution: latest wins
                $clientSyncAt = isset($clientSale['sync_at']) 
                    ? Carbon::parse($clientSale['sync_at']) 
                    : null;
                $serverSyncAt = $serverSale->sync_at;

                if ($clientSyncAt && $serverSyncAt && $clientSyncAt->gt($serverSyncAt)) {
                    // Client is newer, update server
                    $items = $clientSale['items'] ?? [];
                    unset($clientSale['items']);
                    $this->saleRepository->update($serverSale, $clientSale);
                    if (!empty($items)) {
                        $serverSale->items()->delete();
                        foreach ($items as $item) {
                            $serverSale->items()->create($item);
                        }
                    }
                    $conflicts[] = [
                        'id' => $clientSale['id'],
                        'type' => 'sale',
                        'resolution' => 'client_wins',
                    ];
                } elseif ($serverSyncAt && (!$clientSyncAt || $serverSyncAt->gt($clientSyncAt))) {
                    // Server is newer, keep server version
                    $conflicts[] = [
                        'id' => $clientSale['id'],
                        'type' => 'sale',
                        'resolution' => 'server_wins',
                    ];
                } else {
                    // Update if client has data
                    $items = $clientSale['items'] ?? [];
                    unset($clientSale['items']);
                    $this->saleRepository->update($serverSale, $clientSale);
                    if (!empty($items)) {
                        $serverSale->items()->delete();
                        foreach ($items as $item) {
                            $serverSale->items()->create($item);
                        }
                    }
                }
            } else {
                // New sale, create it
                $items = $clientSale['items'] ?? [];
                unset($clientSale['items']);
                $clientSale['user_id'] = $userId;
                $sale = $this->saleRepository->create($clientSale);
                foreach ($items as $item) {
                    $sale->items()->create($item);
                }
            }

            $serverSales[] = Sale::where('id', $clientSale['id'])
                ->where('user_id', $userId)
                ->with('items')
                ->first()
                ->toArray();
        }

        return [
            'server' => $serverSales,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Get server products since last sync.
     */
    private function getServerProducts(string $userId, ?Carbon $lastSyncAt): array
    {
        $query = Product::where('user_id', $userId);
        
        if ($lastSyncAt) {
            $query->where(function ($q) use ($lastSyncAt) {
                $q->where('created_at', '>', $lastSyncAt)
                  ->orWhere('updated_at', '>', $lastSyncAt)
                  ->orWhere('sync_at', '>', $lastSyncAt);
            });
        }

        return $query->get()->toArray();
    }

    /**
     * Get server sales since last sync.
     */
    private function getServerSales(string $userId, ?Carbon $lastSyncAt): array
    {
        $query = Sale::where('user_id', $userId)
            ->with('items');
        
        if ($lastSyncAt) {
            $query->where(function ($q) use ($lastSyncAt) {
                $q->where('created_at', '>', $lastSyncAt)
                  ->orWhere('updated_at', '>', $lastSyncAt)
                  ->orWhere('sync_at', '>', $lastSyncAt);
            });
        }

        return $query->get()->toArray();
    }

    /**
     * Log synchronization.
     */
    private function logSync(string $userId, string $deviceId, Carbon $syncAt): void
    {
        SyncLog::updateOrCreate(
            [
                'user_id' => $userId,
                'device_id' => $deviceId,
            ],
            [
                'last_sync_at' => $syncAt,
            ]
        );
    }
}
