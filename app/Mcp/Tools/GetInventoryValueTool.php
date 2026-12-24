<?php

namespace App\Mcp\Tools;

use App\Services\ProductService;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(
    'Calculates the total monetary value of inventory, total number of distinct products and total stock units. The currency is TND.'
)]
class GetInventoryValueTool extends Tool
{
    public function handle(ProductService $products): Response
    {
        return Response::json($products->getInventoryValue());
    }
}
