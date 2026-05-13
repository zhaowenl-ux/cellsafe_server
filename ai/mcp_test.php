<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use PhpMcp\Server\Server;
use PhpMcp\Server\Transports\StdioServerTransport;
use PhpMcp\Server\Transports\StreamableHttpServerTransport;
#define('STDIN', fopen('php://stdin', 'r'));
#define('STDOUT', fopen('php://stdout', 'w'));
#define('SIGTERM', 15);
try {
    // Build server configuration
    //$server = Server::make()
    //    ->withServerInfo('PHP Calculator Server', '1.0.0') 
    //    ->build();
    $server = Server::make()
    ->withServerInfo('Streamable Server', '1.0.0')
    //->withLogger($logger)
    //->withCache($cache)     // Required for resumability
    ->build();
    // Discover MCP elements via attributes
    $server->discover(
        basePath: __DIR__,
        scanDirs: ['src']
    );

    // Start listening via stdio transport
    #$transport = new StdioServerTransport();
    $mcpPathPrefix = 'mcp';
    
    $transport = new StreamableHttpServerTransport(
        host: '127.0.0.1',      // MCP protocol prohibits 0.0.0.0
        port: 8080,
        //mcpPathPrefix: $mcpPathPrefix,
        enableJsonResponse: false,  // Use SSE streaming (default)
        stateless: false            // Enable stateless mode for session-less clients
    );
    $server->listen($transport);

} catch (\Throwable $e) {
    #fwrite(STDERR, "[CRITICAL ERROR] " . $e->getMessage() . "\n");
    echo "[CRITICAL ERROR] " . $e->getMessage() . "\n";
    exit(1);
}