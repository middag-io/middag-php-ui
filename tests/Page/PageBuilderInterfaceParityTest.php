<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Page;

use Middag\Ui\Page\Contract\PageBuilderInterface;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Tests\Support\AssertsBuilderInterfaceParity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PageBuilder::class)]
final class PageBuilderInterfaceParityTest extends TestCase
{
    use AssertsBuilderInterfaceParity;

    #[Test]
    public function testInterfaceAndClassAgree(): void
    {
        $this->assertBuilderParity(PageBuilder::class, PageBuilderInterface::class);
    }
}
