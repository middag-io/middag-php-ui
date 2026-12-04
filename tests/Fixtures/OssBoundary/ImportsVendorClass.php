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

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\{Request, Response};

// Negative fixture: imports outside the package.
final class ImportsVendorClass
{
    public function __construct(private LoggerInterface $logger) {}
}
