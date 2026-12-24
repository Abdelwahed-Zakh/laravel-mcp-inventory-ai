<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\QueryException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Returns detailed information about a single product identified by its unique SKU.')]
class GetProductDetailsTool extends Tool
{
    public function handle(Request $request, ProductService $products): Response
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:100'],
        ]);

        try {
            $product = $products->getProductBySku($validated['sku']);
        } catch (QueryException $e) {
            report($e);

            return Response::error('Inventory data is temporarily unavailable.');
        }

        return $product
            ? Response::json($product->toArray())
            : Response::error("Product with SKU {$validated['sku']} was not found.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'sku' => $schema->string()->min(1)->description('Unique SKU, for example LAP-001.')->required(),
        ];
    }
}
