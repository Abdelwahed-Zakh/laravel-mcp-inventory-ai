<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductService
{
    public const DEFAULT_THRESHOLD = 10;

    private const MAX_LIMIT = 20;

    private const COLUMNS = ['id', 'name', 'sku', 'category', 'price', 'stock'];

    private const SORTABLE = ['name', 'price', 'stock'];

    public function getProducts(int $page = 1, int $limit = 10): array
    {
        return $this->paginate(Product::query()->orderBy('name')->orderBy('id'), $page, $limit);
    }

    /**
     * Filters: keyword, category, min_price, max_price, in_stock, sort_by, sort_direction, page, limit.
     */
    public function searchProducts(array $filters = []): array
    {
        $query = Product::query();

        // Every word must match the name or SKU, in any order.
        $keywords = preg_split('/\s+/u', trim($filters['keyword'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($keywords as $word) {
            $query->where(fn (Builder $q) => $q->where('name', 'like', "%{$word}%")->orWhere('sku', 'like', "%{$word}%"));
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['in_stock'])) {
            $query->where('stock', $filters['in_stock'] ? '>' : '=', 0);
        }

        $sortBy = in_array($filters['sort_by'] ?? null, self::SORTABLE, true) ? $filters['sort_by'] : 'name';
        $direction = ($filters['sort_direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sortBy, $direction)->orderBy('id');

        return $this->paginate($query, (int) ($filters['page'] ?? 1), (int) ($filters['limit'] ?? 10));
    }

    public function getLowStockProducts(int $threshold = self::DEFAULT_THRESHOLD, int $page = 1, int $limit = 10): array
    {
        $query = Product::query()->where('stock', '<', $threshold)->orderBy('stock')->orderBy('id');

        return ['threshold' => $threshold, ...$this->paginate($query, $page, $limit)];
    }

    public function getProductBySku(string $sku): ?Product
    {
        return Product::query()->select(self::COLUMNS)->where('sku', $sku)->first();
    }

    public function getInventoryValue(): array
    {
        $summary = Product::query()
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(stock), 0) as total_units')
            ->selectRaw('COALESCE(SUM(price * stock), 0) as total_value')
            ->first();

        return [
            'total_products' => (int) $summary->total_products,
            'total_units' => (int) $summary->total_units,
            'total_value' => (string) $summary->total_value,
            'currency' => 'TND',
        ];
    }

    public function getCategoryStatistics(int $threshold = self::DEFAULT_THRESHOLD): array
    {
        return Product::query()
            ->select('category')
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('SUM(stock) as total_units')
            ->selectRaw('SUM(price * stock) as total_value')
            ->selectRaw('MIN(price) as min_price')
            ->selectRaw('MAX(price) as max_price')
            ->selectRaw('AVG(price) as average_price')
            ->selectRaw('SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN stock < ? THEN 1 ELSE 0 END) as low_stock', [$threshold])
            ->groupBy('category')
            ->orderByDesc('total_value')
            ->get()
            ->map(fn ($item) => [
                'category' => $item->category,
                'total_products' => (int) $item->total_products,
                'total_units' => (int) $item->total_units,
                'total_value' => (string) $item->total_value,
                'min_price' => (string) $item->min_price,
                'max_price' => (string) $item->max_price,
                'average_price' => number_format((float) $item->average_price, 2, '.', ''),
                'out_of_stock' => (int) $item->out_of_stock,
                'low_stock' => (int) $item->low_stock,
            ])
            ->all();
    }

    private function paginate(Builder $query, int $page, int $limit): array
    {
        $products = $query->paginate(max(1, min(self::MAX_LIMIT, $limit)), self::COLUMNS, 'page', max(1, $page));

        return [
            'count' => $products->count(),
            'total' => $products->total(),
            'page' => $products->currentPage(),
            'limit' => $products->perPage(),
            'last_page' => $products->lastPage(),
            'has_more' => $products->hasMorePages(),
            'products' => $products->items(),
        ];
    }
}
