<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Fixtures\OssBoundary;

// Negative fixture: HTTP, network and output buffering are transport.
final class TransportCalls
{
    public function send(): void
    {
        header('X-Test: 1');
        headers_sent();
        setcookie('a', 'b');
        setrawcookie('a', 'b');
        http_response_code(204);
        \header_remove('X-Test');
        curl_init();
        curl_exec(null);
        fsockopen('localhost', 80);
        stream_socket_client('tcp://localhost:80');
        file_get_contents('https://example.test/data.json');
        ob_start();
        ob_get_clean();
        printf('%s', 'x');
    }
}
