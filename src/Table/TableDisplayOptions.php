<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Table;

use JsonSerializable;

/**
 * General behavior options for a data table, carried on the wire as data.
 * The first-party client does not read `sortColumn`, `sortDirection`,
 * `selectable` or `searchable`: they have no effect there.
 *
 * @api
 */
final readonly class TableDisplayOptions implements JsonSerializable
{
    public function __construct(
        public int $perPage = 25,
        public ?string $sortColumn = null,
        public string $sortDirection = 'desc',
        public bool $selectable = false,
        public bool $searchable = false,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $payload = [
            'perPage' => $this->perPage,
            'sortDirection' => $this->sortDirection,
            'selectable' => $this->selectable,
            'searchable' => $this->searchable,
        ];

        if ($this->sortColumn !== null) {
            $payload['sortColumn'] = $this->sortColumn;
        }

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['perPage', 'sortDirection', 'selectable', 'searchable'],
            'properties' => ['perPage' => ['type' => 'integer'], 'sortDirection' => ['type' => 'string'], 'selectable' => ['type' => 'boolean'], 'searchable' => ['type' => 'boolean'], 'sortColumn' => ['type' => 'string']],
            'additionalProperties' => false];
    }
}
