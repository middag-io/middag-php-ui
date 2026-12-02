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
 * What a partial Fragment carries, so the client routes it without guessing.
 *
 * A closed control enum once it leaves the provisional shapes: adding a value
 * is then a MAJOR change (see API-STABILITY.md).
 * CUSTOM is the escape hatch: pair it with the Fragment's customType to ship a
 * host-specific payload kind the client knows how to mount, without widening
 * this enum.
 *
 * Provisional: no first-party client reads this shape yet, so it stays
 * outside the support promise until one does. The schema keeps publishing it,
 * marked as provisional (see "Provisional wire shapes" in API-STABILITY.md).
 *
 * @internal
 */
enum FragmentKind: string
{
    use ProvidesJsonSchema {
        jsonSchema as private caseSchema;
    }

    case Block = 'block';

    case Region = 'region';

    case Table = 'table';

    case Form = 'form';

    case Detail = 'detail';

    case Inspector = 'inspector';

    case Notifications = 'notifications';

    case Custom = 'custom';

    /** @return array<string, mixed> */
    public static function jsonSchema(): array
    {
        return ['description' => 'Provisional: outside the support promise until a first-party client reads it; may change or be removed in any release.'] + self::caseSchema();
    }
}
