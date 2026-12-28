<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Shared\Enum;

use Middag\Ui\Shared\Concerns\ProvidesJsonSchema;

/**
 * Wire catalog of renderable form field components — the discriminant of a
 * {@see FormFieldNode} on the wire.
 *
 * Mirrors @middag-io/react's `FormFieldType`: it is the renderer's component
 * catalog, NOT the builder catalog. It is deliberately distinct from
 * {@see FieldType} (the MVP builder catalog used by FieldDefinition): the wire
 * catalog adds renderer-only components (phone, document, currency, color,
 * slug, rating, date_range) and also carries the builder intents richtext,
 * time and autocomplete, which hosts emit verbatim as component values.
 *
 * The value formats of these components are part of the wire contract:
 * changing one is a MAJOR change.
 *
 * @api
 */
enum FormComponent: string
{
    use ProvidesJsonSchema;

    case Text = 'text';

    case Textarea = 'textarea';

    case Password = 'password';

    case Otp = 'otp';

    case Email = 'email';

    case Url = 'url';

    case Int = 'int';

    case Float = 'float';

    case Slider = 'slider';

    case Select = 'select';

    case NativeSelect = 'native_select';

    case Multiselect = 'multiselect';

    case Radio = 'radio';

    case Checkbox = 'checkbox';

    case Switch = 'switch';

    case Date = 'date';

    case DateTime = 'datetime';

    /**
     * Whole seconds (integer >= 0), or `null` when empty; `props.units` and
     * `props.defaultUnit` are unit sizes in seconds.
     */
    case Duration = 'duration';

    case File = 'file';

    case EntityPicker = 'entity_picker';

    case Phone = 'phone';

    case Document = 'document';

    case Currency = 'currency';

    case Color = 'color';

    case Slug = 'slug';

    case Tags = 'tags';

    case Rating = 'rating';

    case DateRange = 'date_range';

    case Hidden = 'hidden';

    case Static = 'static';

    case Header = 'header';

    /**
     * An HTML fragment string, e.g. `<p>Hi <strong>there</strong></p>`; `''`
     * when empty. The component is what says that the value carries formatted
     * text. The client emits only the markup its editor produces and never
     * injects the received HTML; a link inside it follows the rule of any other
     * address of the page. The host sanitizes the value when it stores it and
     * when it outputs it.
     */
    case Richtext = 'richtext';

    /**
     * A 24-hour `HH:mm` string; a producer may send `HH:mm:ss`, which the
     * client shows as `HH:mm` and keeps until the user edits it; `''` when
     * empty. No date, no time zone.
     */
    case Time = 'time';

    /**
     * One string, the `value` of one of `props.options`; `''` when empty. No
     * free text and no remote search (that is `entity_picker`). A value
     * outside `options` is kept and shown as is.
     */
    case Autocomplete = 'autocomplete';
}
