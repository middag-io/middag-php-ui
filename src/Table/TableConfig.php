<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Table;

use JsonSerializable;
use Middag\Ui\Action\Contract\ActionInterface;
use Middag\Ui\Shared\WireLists;

/**
 * Table configuration DTO.
 *
 * Full definition of a table's structure and behavior.
 *
 * @api
 */
final readonly class TableConfig implements JsonSerializable
{
    /**
     * @param Column[]            $columns
     * @param FilterDefinition[]  $filters
     * @param ActionInterface[]   $rowActions  Per-row actions (link/route/request targets, {id} template)
     * @param ActionInterface[]   $bulkActions Actions applied to selected rows
     * @param TableDisplayOptions $options     General table behavior options
     */
    public function __construct(
        public array $columns,
        public array $filters = [],
        public array $rowActions = [],
        public array $bulkActions = [],
        public TableDisplayOptions $options = new TableDisplayOptions(),
    ) {}

    /**
     * Serialize the table configuration for JSON consumers.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'columns' => array_map(
                static fn (Column $column): array => $column->jsonSerialize(),
                WireLists::entries($this->columns, 'Table columns'),
            ),
        ];

        if ($this->filters !== []) {
            $payload['filters'] = array_map(
                static fn (FilterDefinition $filter): array => $filter->jsonSerialize(),
                WireLists::entries($this->filters, 'Table filters'),
            );
        }

        if ($this->rowActions !== []) {
            $payload['rowActions'] = array_map(
                static fn (ActionInterface $action): array => $action->jsonSerialize(),
                WireLists::entries($this->rowActions, 'Table row actions'),
            );
        }

        if ($this->bulkActions !== []) {
            $payload['bulkActions'] = array_map(
                static fn (ActionInterface $action): array => $action->jsonSerialize(),
                WireLists::entries($this->bulkActions, 'Table bulk actions'),
            );
        }

        $payload['options'] = $this->options->jsonSerialize();

        return $payload;
    }

    /**
     * @api
     *
     * @return array<string, mixed>
     */
    public static function jsonSchema(): array
    {
        return ['type' => 'object', 'required' => ['columns', 'options'],
            'properties' => ['columns' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Column']], 'filters' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/FilterDefinition']], 'rowActions' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Action']], 'bulkActions' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Action']], 'options' => ['$ref' => '#/$defs/TableDisplayOptions']],
            'additionalProperties' => false];
    }
}
