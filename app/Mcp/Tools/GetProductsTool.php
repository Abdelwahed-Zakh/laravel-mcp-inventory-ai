<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(<<<'MARKDOWN'
    Lists inventory products with pagination.

    Returns product names, SKUs, categories,
    prices in TND and stock quantities.

    Returns 10 products per page by default.
    Maximum 20 products per page.

    Use total and has_more to identify additional results.
    Use search-products-tool for filtered searches.
    MARKDOWN
)]
class GetProductsTool extends Tool
{
    public function handle(Request $request, ProductService $products): Response
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        return Response::json($products->getProducts($validated['page'] ?? 1, $validated['limit'] ?? 10));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->min(1)->default(1)->description('Page number starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(20)->default(10)->description('Number of products per page.'),
        ];
    }
}
