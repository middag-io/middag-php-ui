<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\Enum;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * How the client applies a RegionUpdate to an existing region.
 *
 * - REPLACE — swap the whole region content for the given blocks (empty clears it).
 * - APPEND  — add the given blocks after the current ones (infinite scroll).
 * - PREPEND — add the given blocks before the current ones (insert at top).
 * - REMOVE  — drop the blocks whose key matches one of the given keys.
 * - UPDATE  — replace in place the blocks whose key matches a given block's key.
 *
 * REMOVE reads the keys list; the other modes read the blocks list.
 *
 * Provisional: no first-party client reads this shape yet, so it stays
 * outside the support promise until one does. The schema keeps publishing it,
 * marked as provisional (see "Provisional wire shapes" in API-STABILITY.md).
 *
 * @internal
 */
enum RegionUpdateMode: string
{
    use ProvidesJsonSchema {
        jsonSchema as private caseSchema;
    }

    case Replace = 'replace';

    case Append = 'append';

    case Prepend = 'prepend';

    case Remove = 'remove';

    case Update = 'update';

    /** @return array<string, mixed> */
    public static function jsonSchema(): array
    {
        return ['description' => 'Provisional: outside the support promise until a first-party client reads it; may change or be removed in any release.'] + self::caseSchema();
    }
}
