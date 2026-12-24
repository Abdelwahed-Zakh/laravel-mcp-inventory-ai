<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetCategoryStatisticsTool;
use App\Mcp\Tools\GetInventoryValueTool;
use App\Mcp\Tools\GetLowStockTool;
use App\Mcp\Tools\GetProductDetailsTool;
use App\Mcp\Tools\GetProductsTool;
use App\Mcp\Tools\SearchProductsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Inventory Server')]
#[Version('1.0.0')]
#[Instructions('Provides tools for inventory management.')]
class InventoryServer extends Server
{
    protected array $tools = [
        GetProductsTool::class,
        SearchProductsTool::class,
        GetLowStockTool::class,
        GetProductDetailsTool::class,
        GetInventoryValueTool::class,
        GetCategoryStatisticsTool::class,
    ];
}
