<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Schema;

use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionResult;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Action\ConditionalAction;
use Middag\Ui\Action\Confirmation;
use Middag\Ui\Block\ActionGridBlockData;
use Middag\Ui\Block\ActionGridItem;
use Middag\Ui\Block\ActivityTimelineBlockData;
use Middag\Ui\Block\ActivityTimelineEntry;
use Middag\Ui\Block\AnnotatedValue;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\CardGridBlockData;
use Middag\Ui\Block\CardGridColumnDef;
use Middag\Ui\Block\ChartBlockData;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\DenseTableBlockData;
use Middag\Ui\Block\DenseTableColumnDef;
use Middag\Ui\Block\DenseTableFilterDef;
use Middag\Ui\Block\DenseTablePagination;
use Middag\Ui\Block\DenseTableSort;
use Middag\Ui\Block\DetailPanelBlockData;
use Middag\Ui\Block\DetailPanelFieldDef;
use Middag\Ui\Block\DetailPanelSectionDef;
use Middag\Ui\Block\EmptyStateBlockData;
use Middag\Ui\Block\EmptyStateDef;
use Middag\Ui\Block\EntityRef;
use Middag\Ui\Block\FormPanelBlockData;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\Block\LinkGroupItem;
use Middag\Ui\Block\LinkListBlockData;
use Middag\Ui\Block\LinkListItem;
use Middag\Ui\Block\LinkStatusItem;
use Middag\Ui\Block\MarkdownPanelBlockData;
use Middag\Ui\Block\MetricCardBlockData;
use Middag\Ui\Block\ProgressValue;
use Middag\Ui\Block\RichStatusValue;
use Middag\Ui\Block\StatusStripBlockData;
use Middag\Ui\Block\StatusStripItem;
use Middag\Ui\Block\TabsBlockData;
use Middag\Ui\EditablePanel\EditablePanelDescriptor;
use Middag\Ui\Envelope\Contract\ContractEnvelopeInterface;
use Middag\Ui\Form\DateRangeValue;
use Middag\Ui\Form\FieldConstraints;
use Middag\Ui\Form\FieldError;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FieldPropsBase;
use Middag\Ui\Form\FileValue;
use Middag\Ui\Form\FormCondition;
use Middag\Ui\Form\FormErrorBags;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Form\FormFieldDocumentMask;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormFieldValidation;
use Middag\Ui\Form\FormGroupNode;
use Middag\Ui\Form\FormHeaderNode;
use Middag\Ui\Form\FormSchemaNode;
use Middag\Ui\Form\FormSectionNode;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Form\OptionFieldProps;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Navigation\Breadcrumb;
use Middag\Ui\Navigation\NavigationNode;
use Middag\Ui\Navigation\NavigationTree;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Page\PageMeta;
use Middag\Ui\Page\PageProps;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\Fragment;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Region\RegionUpdate;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\ActionTargetKind;
use Middag\Ui\Shared\Enum\CardGridVariant;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\Enum\ColumnVariant;
use Middag\Ui\Shared\Enum\ConditionalActionVariant;
use Middag\Ui\Shared\Enum\DeltaDirection;
use Middag\Ui\Shared\Enum\Emphasis;
use Middag\Ui\Shared\Enum\EmptyStateVariant;
use Middag\Ui\Shared\Enum\FieldType;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\Enum\FragmentKind;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\NotificationLevel;
use Middag\Ui\Shared\Enum\RegionUpdateMode;
use Middag\Ui\Shared\Enum\RenderTarget;
use Middag\Ui\Shared\Enum\Size;
use Middag\Ui\Shared\Enum\ThemeMode;
use Middag\Ui\Shared\Enum\TimestampFormat;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\Enum\ValueFormat;
use Middag\Ui\Shared\ValueObject\AllowedLinks;
use Middag\Ui\Shared\ValueObject\FlashMessages;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\SharedAuth;
use Middag\Ui\Shared\ValueObject\SharedProps;
use Middag\Ui\Shared\ValueObject\SharedTheme;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\Column;
use Middag\Ui\Table\FilterDefinition;
use Middag\Ui\Table\Pagination;
use Middag\Ui\Table\TableConfig;
use Middag\Ui\Table\TableDisplayOptions;
use UnitEnum;

/**
 * Collects the hand-authored `jsonSchema()` of every wire value object and enum
 * into a single JSON Schema (draft 2020-12) bundle.
 *
 * The schema is the canonical machine-readable wire contract: PHP VOs
 * are the source of truth, this registry bundles their schemas, and the emitter
 * (bin/emit-schemas.php) writes them for downstream codegen (TS types, zod) and
 * the MCP server. Each VO co-locates its `jsonSchema()` with its
 * `jsonSerialize()`; SchemaRoundtripTest guarantees the two never drift.
 *
 * @internal
 */
final class SchemaRegistry
{
    public const string JSON_SCHEMA_DRAFT = 'https://json-schema.org/draft/2020-12/schema';

    /**
     * Base of every bundle `$id`. The path carries the MAJOR version of the
     * wire contract, so each MAJOR publishes its schemas at a URL of its own.
     */
    public const string ID_BASE = 'https://ui-docs.middag.io/schemas/ui/2/';

    /**
     * Every type that contributes a `$def`, keyed by its schema name (the basename
     * used in `#/$defs/<Name>` references). The page/fragment roots live here too.
     *
     * @var array<string, class-string>
     */
    private const array TYPES = [
        // Envelope roots.
        'PageContract' => PageContract::class,
        'Fragment' => Fragment::class,
        'PageProps' => PageProps::class,
        // Shared label primitives.
        'Label' => Label::class,
        'Translatable' => Translatable::class,
        // Page + layout.
        'PageMeta' => PageMeta::class,
        'LayoutDescriptor' => LayoutDescriptor::class,
        'BlockDescriptor' => BlockDescriptor::class,
        'Breadcrumb' => Breadcrumb::class,
        'InspectorDescriptor' => InspectorDescriptor::class,
        'EditablePanelDescriptor' => EditablePanelDescriptor::class,
        // Actions.
        'Action' => Action::class,
        'ActionTarget' => ActionTarget::class,
        'Confirmation' => Confirmation::class,
        // Notifications + identity.
        'Notification' => Notification::class,
        'Identity' => Identity::class,
        // Navigation.
        'NavigationNode' => NavigationNode::class,
        'NavigationTree' => NavigationTree::class,
        // Shared props (second root bundle).
        'SharedProps' => SharedProps::class,
        'SharedAuth' => SharedAuth::class,
        'SharedTheme' => SharedTheme::class,
        'FlashMessages' => FlashMessages::class,
        // Tables.
        'TableConfig' => TableConfig::class,
        'TableDisplayOptions' => TableDisplayOptions::class,
        'Column' => Column::class,
        'FilterDefinition' => FilterDefinition::class,
        'Pagination' => Pagination::class,
        // Polling.
        'PollConfig' => PollConfig::class,
        // Charts + tabs + forms.
        'ChartSeries' => ChartSeries::class,
        'Tab' => Tab::class,
        'FormStep' => FormStep::class,
        'FieldConstraints' => FieldConstraints::class,
        'FileValue' => FileValue::class,
        'DateRangeValue' => DateRangeValue::class,
        'FieldError' => FieldError::class,
        'FieldMessage' => FieldMessage::class,
        'FormErrors' => FormErrors::class,
        'FormErrorBags' => FormErrorBags::class,
        // Form schema tree (the canonical form-field union, reached from the
        // `form_panel` block payload).
        'FormSchemaNode' => FormSchemaNode::class,
        'FormFieldNode' => FormFieldNode::class,
        'FormSectionNode' => FormSectionNode::class,
        'FormGroupNode' => FormGroupNode::class,
        'FormHeaderNode' => FormHeaderNode::class,
        'FieldPropsBase' => FieldPropsBase::class,
        'OptionFieldProps' => OptionFieldProps::class,
        'FormCondition' => FormCondition::class,
        'FormFieldValidation' => FormFieldValidation::class,
        'FormFieldDocumentMask' => FormFieldDocumentMask::class,
        // Server-push slices.
        'RegionUpdate' => RegionUpdate::class,
        'ActionResult' => ActionResult::class,
        // Block data shapes (schema-only): BlockDescriptor binds each payload to
        // the block `type` it belongs to.
        'ConditionalAction' => ConditionalAction::class,
        'EmptyStateDef' => EmptyStateDef::class,
        'CardGridBlockData' => CardGridBlockData::class,
        'CardGridColumnDef' => CardGridColumnDef::class,
        'EntityRef' => EntityRef::class,
        'DenseTableColumnDef' => DenseTableColumnDef::class,
        'DenseTablePagination' => DenseTablePagination::class,
        'DenseTableSort' => DenseTableSort::class,
        'DenseTableFilterDef' => DenseTableFilterDef::class,
        'DenseTableBlockData' => DenseTableBlockData::class,
        'RichStatusValue' => RichStatusValue::class,
        'AnnotatedValue' => AnnotatedValue::class,
        'ProgressValue' => ProgressValue::class,
        'LinkGroupItem' => LinkGroupItem::class,
        'LinkStatusItem' => LinkStatusItem::class,
        'AllowedLinks' => AllowedLinks::class,
        'MetricCardBlockData' => MetricCardBlockData::class,
        'EmptyStateBlockData' => EmptyStateBlockData::class,
        'StatusStripItem' => StatusStripItem::class,
        'StatusStripBlockData' => StatusStripBlockData::class,
        'DetailPanelFieldDef' => DetailPanelFieldDef::class,
        'DetailPanelSectionDef' => DetailPanelSectionDef::class,
        'DetailPanelBlockData' => DetailPanelBlockData::class,
        'ActivityTimelineEntry' => ActivityTimelineEntry::class,
        'ActivityTimelineBlockData' => ActivityTimelineBlockData::class,
        'MarkdownPanelBlockData' => MarkdownPanelBlockData::class,
        'LinkListItem' => LinkListItem::class,
        'LinkListBlockData' => LinkListBlockData::class,
        'ChartBlockData' => ChartBlockData::class,
        'TabsBlockData' => TabsBlockData::class,
        'ActionGridBlockData' => ActionGridBlockData::class,
        'ActionGridItem' => ActionGridItem::class,
        'FormPanelBlockData' => FormPanelBlockData::class,
        // Enums.
        'ActionIntent' => ActionIntent::class,
        'ActionTargetKind' => ActionTargetKind::class,
        'CardGridVariant' => CardGridVariant::class,
        'ConditionalActionVariant' => ConditionalActionVariant::class,
        'DeltaDirection' => DeltaDirection::class,
        'Emphasis' => Emphasis::class,
        'EmptyStateVariant' => EmptyStateVariant::class,
        'Tone' => Tone::class,
        'TimestampFormat' => TimestampFormat::class,
        'ChartType' => ChartType::class,
        'ColumnVariant' => ColumnVariant::class,
        'FieldType' => FieldType::class,
        'FilterType' => FilterType::class,
        'FormComponent' => FormComponent::class,
        'FragmentKind' => FragmentKind::class,
        'HttpMethod' => HttpMethod::class,
        'NotificationLevel' => NotificationLevel::class,
        'RegionUpdateMode' => RegionUpdateMode::class,
        'RenderTarget' => RenderTarget::class,
        'Size' => Size::class,
        'ThemeMode' => ThemeMode::class,
        'ValueFormat' => ValueFormat::class,
    ];

    /**
     * The `$defs` map: every type name → its JSON Schema fragment.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defs(): array
    {
        $defs = [];
        foreach (self::TYPES as $name => $fqcn) {
            /** @var array<string, mixed> $schema */
            $schema = $fqcn::jsonSchema();

            if (is_subclass_of($fqcn, UnitEnum::class)) {
                $schema[EnumPolicy::KEYWORD] = EnumPolicy::forDef($name);
            }

            $defs[$name] = $schema;
        }

        return $defs;
    }

    /**
     * Build a self-contained bundle whose root references one `$def`.
     *
     * @return array<string, mixed>
     */
    public static function bundle(string $rootName, string $file, string $title, string $description): array
    {
        return [
            '$schema' => self::JSON_SCHEMA_DRAFT,
            '$id' => self::ID_BASE . $file,
            'title' => $title,
            'description' => $description,
            'x-contract-version' => ContractEnvelopeInterface::VERSION,
            '$ref' => '#/$defs/' . $rootName,
            '$defs' => self::defs(),
        ];
    }

    /**
     * The full page wire contract (PageContract envelope as root).
     *
     * @return array<string, mixed>
     */
    public static function pageContract(): array
    {
        return self::bundle(
            'PageContract',
            'page-contract.json',
            'MIDDAG Page Contract',
            'Wire contract for a full page render. Generated from middag-io/ui PHP value objects (jsonSchema()). Source of truth for the TypeScript types and zod schema in @middag-io/react.',
        );
    }

    /**
     * The fragment wire contract (Fragment envelope as root) for server-push slices.
     *
     * @return array<string, mixed>
     */
    public static function fragment(): array
    {
        return self::bundle(
            'Fragment',
            'fragment.json',
            'MIDDAG Fragment Contract',
            'Provisional: wire contract for a server-push fragment (partial update), outside the support promise until a first-party client reads it. Generated from middag-io/ui PHP value objects (jsonSchema()).',
        );
    }

    /**
     * The page props wire contract (PageProps as root): the contract plus the
     * page-level settings that travel next to it.
     *
     * @return array<string, mixed>
     */
    public static function pageProps(): array
    {
        return self::bundle(
            'PageProps',
            'page-props.json',
            'MIDDAG Page Props',
            'Wire contract for the props of a page response: contract, overlay, help, inspector and editablePanel. overlay is rendered by the open-source client; editablePanel is rendered by a shell that mounts the editable panel (the open-source client exports the components, none of its shells mounts them); help and inspector are the open layer that carries data to a commercial client. The root is open so a host can merge its own props. Generated from middag-io/ui PHP value objects (jsonSchema()).',
        );
    }

    /**
     * The shared props wire contract (SharedProps as root).
     *
     * @return array<string, mixed>
     */
    public static function sharedProps(): array
    {
        return self::bundle(
            'SharedProps',
            'shared-props.json',
            'MIDDAG Shared Props',
            'Wire contract for the shared props sent with every page: auth, theme, flash, errors, csrfToken, locale, scope and navigation. The root is open so hosts and products can add their own keys. Generated from middag-io/ui PHP value objects (jsonSchema()).',
        );
    }

    /**
     * Bundle file name → bundle, for the emitter to iterate.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function bundles(): array
    {
        return [
            'page-contract.json' => self::pageContract(),
            'page-props.json' => self::pageProps(),
            'fragment.json' => self::fragment(),
            'shared-props.json' => self::sharedProps(),
        ];
    }

    /**
     * All registered FQCNs (for coverage tests).
     *
     * @return array<string, class-string>
     */
    public static function types(): array
    {
        return self::TYPES;
    }
}
