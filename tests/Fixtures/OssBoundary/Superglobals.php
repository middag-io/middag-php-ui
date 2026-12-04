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

// Negative fixture: request state belongs to the transport.
final class Superglobals
{
    public function read(): array
    {
        return [
            $_GET, $_POST, $_REQUEST, $_COOKIE, $_SERVER, $_FILES, $_SESSION, $_ENV, $GLOBALS,
            "interpolated $_GET[a]",
        ];
    }
}
