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

// Negative fixture: a method named render* that returns markup.
final class RenderReturnsString
{
    public function render(): string
    {
        return '';
    }

    public function renderMaybe(): ?string
    {
        return null;
    }

    public function renderEither(): int|string
    {
        return 1;
    }

    public function renderData(): array
    {
        return [];
    }

    public function name(): string
    {
        return '';
    }
}
