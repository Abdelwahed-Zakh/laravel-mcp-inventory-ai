<?php

use App\Mcp\Servers\InventoryServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/inventory', InventoryServer::class);
