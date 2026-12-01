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

use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Table\CrudBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The layouts the client renders are `stack`, `sidebar`, `dashboard` and
 * `wizard` (see the README). Every layout a builder emits by default must be
 * one of them, so a convention page never reaches the client with a template
 * it cannot render.
 *
 * @internal
 */
#[CoversClass(CrudBuilder::class)]
#[CoversClass(PageBuilder::class)]
final class LayoutSetTest extends TestCase
{
    private const array DOCUMENTED_LAYOUTS = ['stack', 'sidebar', 'dashboard', 'wizard'];

    #[Test]
    public function pageBuilderDefaultsToADocumentedLayout(): void
    {
        self::assertContains(PageBuilder::page('x')->build()->layout->template, self::DOCUMENTED_LAYOUTS);
    }

    #[Test]
    #[DataProvider('crudActionProvider')]
    public function everyCrudPageEmitsADocumentedLayout(string $action): void
    {
        self::assertContains(CrudBuilder::for('App\Agent')->build($action)->layout->template, self::DOCUMENTED_LAYOUTS);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function crudActionProvider(): array
    {
        return ['index' => ['index'], 'create' => ['create'], 'edit' => ['edit'], 'show' => ['show']];
    }

    #[Test]
    public function crudShowUsesTheSidebarRegions(): void
    {
        $layout = CrudBuilder::for('App\Agent')->build('show')->layout;

        self::assertSame('sidebar', $layout->template);
        self::assertSame(['main', 'aside'], array_keys($layout->regions));
    }
}
