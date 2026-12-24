<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(<<<'MARKDOWN'
    Returns aggregated inventory statistics grouped by category.

    For each category, returns:
    - Total distinct products.
    - Total units in stock.
    - Total inventory value in TND.
    - Minimum, maximum and average product prices.
    - Number of out-of-stock products.
    - Number of low-stock products, including out-of-stock products.

    Categories are sorted by inventory value descending.

    Use this tool for category comparisons, inventory reports,
    financial analysis and stock distribution.

    The default low stock threshold is 10 units.
    MARKDOWN
)]
class GetCategoryStatisticsTool extends Tool
{
    public function handle(Request $request, ProductService $products): Response
    {
        $validated = $request->validate([
            'threshold' => ['sometimes', 'integer', 'min:1'],
        ]);

        $threshold = $validated['threshold'] ?? ProductService::DEFAULT_THRESHOLD;
        $statistics = $products->getCategoryStatistics($threshold);

        return Response::json([
            'currency' => 'TND',
            'threshold' => $threshold,
            'total_categories' => count($statistics),
            'categories' => $statistics,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'threshold' => $schema->integer()->min(1)->default(10)->description('Low stock threshold. Defaults to 10.'),
        ];
    }
}
