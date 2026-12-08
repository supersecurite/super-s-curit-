<?php

use App\Http\Middleware\ValidateEditorialMcpToken;
use App\Mcp\Servers\EditorialServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/editorial', EditorialServer::class)
    ->middleware(ValidateEditorialMcpToken::class);
