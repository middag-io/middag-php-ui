<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

class UnqualifiedGlobalNames extends moodle_base
{
    public function reach(): void
    {
        new moodle_url('/');
        moodle_page::instance();
        has_capability('x');
    }
}
