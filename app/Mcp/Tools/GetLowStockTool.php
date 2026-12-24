<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(<<<'MARKDOWN'
    Finds products with stock below a given threshold.

    The default low stock threshold is 10 units.
    If the user does not specify a threshold, use 10.

    Products with zero stock are included.
    Results are sorted by stock quantity ascending.

    Returns paginated results.
    Use total to know the complete number of matching products.
    MARKDOWN
)]
class GetLowStockTool extends Tool
{
    public function handle(Request $request, ProductService $products): Response
    {
        $validated = $request->validate([
            'threshold' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        return Response::json($products->getLowStockProducts(
            $validated['threshold'] ?? ProductService::DEFAULT_THRESHOLD,
            $validated['page'] ?? 1,
            $validated['limit'] ?? 10,
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'threshold' => $schema->integer()->min(1)->default(10)->description(
                'Stock threshold. Use 10 when unspecified. Only products below this value are returned.'
            ),
            'page' => $schema->integer()->min(1)->default(1)->description('Page number starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(20)->default(10)->description('Number of products per page.'),
        ];
    }
}
