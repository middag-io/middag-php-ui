# Upgrading

Support starts at `2.0.0`.

Each MAJOR release after `2.0.0` adds an entry here: what changed in the
`@api` surface and what a consumer does about it, with the old and the new
symbol. A change that can be deprecated first is announced in a MINOR, as
[`API-STABILITY.md`](API-STABILITY.md) states.

## 2.0.0

This entry grows with each release candidate and becomes the entry of `2.0.0`.

### Who writes a class of an interface of this library

- **`Page\Contract\PageBuilderInterface`** has one more method, `allowedLinks(AllowedLinks $links): static`. A class that implements the interface and does not extend `PageBuilder` adds it. `help()` takes `string|Translatable` in `$title` and `$body`.
- **`Region\Contract\RegionBuilderInterface`**: `metricCard()` takes `string|Translatable` in `$label`, and `emptyState()` takes `string|Translatable|null` in `$description` and `$cta`. An implementation widens its parameters in the same way.

### Who reads the public properties

- `ChartSeries::$label` and `FormHeaderNode::$label` are `string|Translatable`. Code that reads one as a string checks the type first.

### Who draws a page

- **An option may say `allowed: false`** in the fields that show a list (`select`, `native_select`, `multiselect`, `radio`, `autocomplete` and `entity_picker`). It is what the record holds and may not be chosen any more: show it, marked, while it is the value of the field, and do not offer it again. Without the key the option may be chosen. A client that does not know the key shows it as any other option, and the server decides.
- **The schema of `date` and `datetime` says what `FormFieldNode` checks.** Each component has a branch of its own in `FormFieldNode`. `min` and `max` of `date` are a day, those of `datetime` are a day and a time, and both exist in the calendar; `step` of `date` is a whole number, at least 1. Before, the schema accepted either form on both components, and `2026-02-30`. What to do: generate your types again. A page built with this library does not change, because `FormFieldNode` already refused such a hint. Who writes the JSON by hand gets it refused by the schema now.

### Who builds a page

- **What a link opens.** A page may carry `allowedLinks`. A client that reads it opens only `https:`, the site itself and what this list names, so a page with a `mailto:`, a `tel:` or a link to another site by `http:` declares them:

  ```php
  $page->allowedLinks(new AllowedLinks(['mailto', 'tel'], ['http://legacy.example.org:8080']));
  ```

  This library does not apply the list. Nothing changes until the client of the page reads it.
- **Labels.** Every label, title, description, placeholder and help text that the author of a page writes takes a string or a `Translatable`. A string works as before. What comes from a record (the value of a cell, the `delta` of a metric, the text of a timeline entry) stays a string. Send a `Translatable` in a new place only when your client was generated from the schema of this release: an older one checks the page against its own schema, finds an object where it expects a string, and draws none of the page. `CrudBuilder::filters()` no longer refuses a `Translatable`.
- **A block that cannot be drawn is refused when it is built.** `metricCard()` takes a finite number, a string or `null` in `$value`, and one of `positive`, `negative` and `neutral` in `$deltaDirection`. `emptyState()` takes one of `first_use`, `no_results`, `error` and `permission` in `$variant`, a `$cta` that is not empty, and a `$ctaSecondary` with a label and an href. Anything else throws `InvalidArgumentException`; before, the client drew something else, or nothing. An empty `$value` (`null` or `''`) is now a dash.
- **An entry of a list that the schema does not accept is refused too.** The client checks the whole page before it draws it, so one entry with a member missing took the page down. `BlockBuilder` and `RegionBuilder` now throw `InvalidArgumentException`, with the place and the name of the member:

  | Method | What each entry needs |
  |---|---|
  | `denseTable()`, `cardGrid()` | a column: `key`, `label` |
  | `detailPanel()` | a section: `id`, `title`, `fields`; a field: `key`, `label`, `value` (a text, a number, a boolean or `null`) |
  | `statusStrip()` | `key`, `label`, `value` (a text: write a number as `(string) $count`) and `tone` |
  | `activityTimeline()` | a group: `label`, `entries`; an entry: `id`, `actor`, `action`, `icon`, `tone`, `timestamp` (a number) |
  | `linkList()` | `label` and `href`, which may be `null` |
  | `actionGrid()` | `id`, `label`, `target`, `intent`, `title`, `description` |

  What comes from a database does not stop the page. A text that is shown may be empty or `null`, which goes as an empty text. A `tone` that the client does not know, or that is empty, is drawn neutral, and `null` goes as `neutral`. A `timestamp` that is a number written as text (`'1700000000'`) goes as the number; any other text is refused. The key and the id of an entry are needed.
- **`CrudBuilder` names what it deletes.** The question of the `delete` row action is `Delete "{name}"?`, or the entity and its `{id}` when the table has no `name` column in plain text; the client fills the placeholder. With `i18n()`, or with a `Translatable` label, the texts are intents in the verb domain, as `crud_create` and `crud_edit` already are. A host that uses them adds three keys: `crud_delete`, `crud_delete_message` (placeholder `name`) and `crud_delete_selected`. To write another question, pass an `Action` of your own to `rowActions()`.
- **`CrudBuilder::without()` removes the button too.** `without('create')` no longer leaves the default Create button, `without('edit')` and `without('delete')` no longer leave the default row action, and `build()` refuses the page of an action that was removed. An action you pass to `pageActions()` or `rowActions()` stays.
- **`PollConfig`** refuses a negative `intervalMs` or `stopAfterMs`. `0` still turns the polling, or its limit, off.
- **A `danger` flash message is shown.** `FlashMessages::fromArray()` dropped the level `danger`; it is now read as `error`. Messages that nobody saw may start to appear.
- **`PageBuilder::build()`** also refuses a server-mode table inside a modal with the key of a table of the page: the two would share their query parameters. Give the table of the modal its own key.
- **A bad address in a record leaves the wire, and the page stays.** A `javascript:`, `data:` or `vbscript:` address that you write still throws `InvalidArgumentException`. One that comes from a record (a row of a `dense_table` or a `card_grid`, a field of a `detail_panel`, an entry of an `activity_timeline`) no longer does: the text stays and the address leaves the wire. The value that a row gives to a pattern (`'href' => '{site}'`) and the value of a field of the kind `link` were not read before, and follow the same rule; the value of such a field is its address when the `href` is missing or empty, and only its text otherwise. When a row has such an address, the pattern on the wire names a cell that the library adds to the rows (`{rowAddress1}`), so read the pattern together with its rows. For the bad row the cell is empty, and a client should draw no link there.
- **An empty label is refused in what you write.** `Action`, `Confirmation` (its title), `Table\Column`, `Table\FilterDefinition`, `Page\Tab`, `Form\FormStep` and the two buttons of `emptyState()` throw `InvalidArgumentException` when the label is empty or blank. Everywhere else, but in the field of a form (next item), an empty label is still accepted, because it may come from a record.
- **A form field with no label is refused.** `Form\FormFieldNode` throws `InvalidArgumentException`, with the key of the field, when `label` is missing, empty or blank in `$props`, or is neither a text nor a `Translatable`, such as `false` or `0`. A translation written as an array has a `key` that is not empty, a `domain` and maybe `params`, and nothing else. Before, an empty one drew a field with no name, and a missing one, or one of another kind, made the client draw none of the page. The components `hidden` and `static` may go without a label: they send an empty text, which the schema asks for. What to do: give each field a label. When the name comes from what a customer configured, send another text when it is empty, such as the key of the field. The schema did not change.
- **`CrudBuilder` shows as active only an order that the table declares:** a sortable column of the table, or the default of `sort()`. Before, any name in `$data['sort']` came back as the order in use, also a column that the table does not have. Any other name now gives the default. By convention only `name`, `status`, `created_at` and `updated_at` are sortable. What to do: when your list sorts by another column, declare it, or the table shows the default order while the rows have yours:

  ```php
  $crud->column('amount', static function (array &$column): void { $column['sortable'] = true; });
  ```

  When the list starts in an order that is not a column of the table, give it to `sort()` too, with the same name and direction. The order of the rows is still yours to check before the query.
- **Every list leaves as a list, however it comes.** This covers each list that the schema has: the actions, breadcrumbs and notifications of the page, the blocks of a region, of a tab and of a modal, the actions of a block, the children of a form section and of a form group, the options and units of a field, the values of a condition, and every list in the `data` of a block, such as columns, rows, items and the messages of a field. Outside the page, it covers `RegionUpdate`, `Fragment`, `ActionResult`, `NavigationNode`, `TableConfig` and `FilterDefinition`. A list may have loose keys, as one that `array_filter()` returned has. Where the parameter is not typed as an array (the data of a block, the props of a field), it may also be an object that gives its entries: an `ArrayObject`, a collection, a generator, or a `JsonSerializable` that writes a list. Before, loose keys put an object on the wire, and the client drew none of the page; a collection that keeps its items to itself left empty, with no notice. Anything else in the place of a list, such as a `stdClass`, a closure or `null`, throws `InvalidArgumentException` with the name of the list. What to do: leave out a list that you do not have, and do not send `null`; do not read `$block->data` or `$field->props` by the old keys. A text as a key, such as an id, is fine and leaves with it, but not in the messages of a field, in the value of an applied filter, in the value of a condition and in `options`: there it throws, since the list would lose what it says (`['br' => 'Brazil']`, `['to' => '2026-02-01', 'from' => '2026-01-01']`). Write `['value' => 'br', 'label' => 'Brazil']` and `[$from, $to]`. The data of a block of a type of your own goes as it came. `NavigationTree`, `Identity` and `SharedAuth` still refuse a list with loose keys when they are built, with the name of the list. `CrudBuilder` still drops an applied filter that is neither a text nor a list of texts with keys in order.
- **The value of a condition is a text or a list of texts, and anything else throws.** This is for `visibleWhen` and `disabledWhen` in a field and in a row action, `hiddenWhen` and `requiredWhen` in a field, and `loadingWhen` in a row action. A number, a boolean or `null`, alone or inside the list, throws `InvalidArgumentException` with the name of the condition. The schema never accepted them, and the client drew none of the page. What to do: write `'5'` for `5` and `'true'` for `true`. An operator with no operand (`truthy`, `falsy`, `exists`, `empty`) still needs the key: send `''`. The conditions of the form builder of `middag-io/framework` already go as text.
