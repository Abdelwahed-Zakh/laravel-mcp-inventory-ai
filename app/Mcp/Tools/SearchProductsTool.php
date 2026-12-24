<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(<<<'MARKDOWN'
    Searches inventory products using optional filters.

    Supports:
    - Multi-word search by product name or SKU.
    - Exact category filtering.
    - Minimum and maximum price filtering.
    - Stock availability filtering.
    - Sorting and pagination.

    Keyword order does not matter.
    For example, "Dell laptop" matches "Laptop i5 Dell".

    Use keyword for product types, brands and product names.
    Do not include prices or unnecessary words in keyword.
    Only use category when the exact category is known.

    All prices are expressed in TND.

    By default, returns up to 10 products.
    Use total and has_more to determine if more results exist.
    MARKDOWN
)]
class SearchProductsTool extends Tool
{
    public function handle(Request $request, ProductService $products): Response
    {
        $validated = $request->validate([
            'keyword' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'string', 'max:100'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'numeric', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'sort_by' => ['sometimes', 'in:name,price,stock'],
            'sort_direction' => ['sometimes', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        if (isset($validated['min_price'], $validated['max_price']) && $validated['min_price'] > $validated['max_price']) {
            return Response::error('Minimum price cannot exceed maximum price.');
        }

        return Response::json($products->searchProducts($validated));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()->description(
                'Product name, brand or SKU. Multiple words are supported in any order. Example: Dell laptop.'
            ),
            'category' => $schema->string()->description(
                'Exact product category, such as Computers, Accessories, Smartphones or Storage.'
            ),
            'min_price' => $schema->number()->min(0)->description(
                'LOWER price bound. Products must cost AT LEAST this amount. '
                .'Use for above, more than, or minimum price. Never use for below, under, or less than.'
            ),
            'max_price' => $schema->number()->min(0)->description(
                'UPPER price bound. Products must cost AT MOST this amount. '
                .'Use for below, under, less than, or maximum budget. Example: under 3000 TND means max_price=2999.99.'
            ),
            'in_stock' => $schema->boolean()->description(
                'Optional stock availability filter. True for available products. False for out-of-stock products. '
                .'Omit unless the user explicitly requests availability filtering.'
            ),
            'sort_by' => $schema->string()->enum(['name', 'price', 'stock'])->description('Field used to sort results.'),
            'sort_direction' => $schema->string()->enum(['asc', 'desc'])->description('Ascending or descending sort order.'),
            'page' => $schema->integer()->min(1)->default(1)->description('Page number, starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(20)->default(10)->description('Number of products per page. Maximum 20.'),
        ];
    }
}
