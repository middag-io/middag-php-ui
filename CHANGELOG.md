# Changelog

## [2.0.0-rc.18](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.17...v2.0.0-rc.18) (2027-01-01)


### Bug Fixes

* **schema:** say that a pattern is read as the v flag reads it ([aa05f40](https://github.com/middag-io/middag-php-ui/commit/aa05f400d6097bd68220a54c3a6bb3121e5d8e4d))
* **schema:** say that the pattern of a field is read as the v flag reads it ([037368f](https://github.com/middag-io/middag-php-ui/commit/037368f1496d4205e386d9810f4fd989a7281e4f))


### Documentation

* **form:** say that the pattern of a condition is read as the v flag reads it ([4c19f9a](https://github.com/middag-io/middag-php-ui/commit/4c19f9a5bc83030c11cf44aecb02a2ac414fba98))

## [2.0.0-rc.17](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.16...v2.0.0-rc.17) (2026-12-31)


### Bug Fixes

* **schema:** say in the schema of date and datetime what the form field checks ([7ac6186](https://github.com/middag-io/middag-php-ui/commit/7ac61869ea82d5fda4799416d7910145ff0ff187))


### Documentation

* **form:** describe the file value by its rule and not by its history ([9eb3ca5](https://github.com/middag-io/middag-php-ui/commit/9eb3ca53fdbd3c150a340c925da1b76d3b2c1453))
* **stability:** say that the result of a public piece is part of the promise ([882ca60](https://github.com/middag-io/middag-php-ui/commit/882ca6012c41429d20e7d0aacfa22336e21ca36d))

## [2.0.0-rc.16](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.15...v2.0.0-rc.16) (2026-12-29)


### ⚠ BREAKING CHANGES

* **table:** CrudBuilder ignores a sort that is neither a sortable column of the table nor the default of sort().
* **form:** FormFieldNode throws InvalidArgumentException when the label is missing, empty or blank, except in the components hidden and static.

### Bug Fixes

* **block:** read every list of every block in one place ([3f0b70d](https://github.com/middag-io/middag-php-ui/commit/3f0b70d7cba1716bce4610d5a769fca03a35f1b9))
* **block:** read the lists of a panel and of a timeline however they come ([3946374](https://github.com/middag-io/middag-php-ui/commit/3946374e744dcc9a6ba22d939be2080791571cf5))
* **block:** take the sections of a panel as an object too, and refuse what is not a list ([9714b9e](https://github.com/middag-io/middag-php-ui/commit/9714b9e4dd69e2540c4c877edbd89ba14a907975))
* **form:** refuse a form field with no label ([9805ccc](https://github.com/middag-io/middag-php-ui/commit/9805ccc6c0c3e01268a11ed4a92ac677f03a7433))
* **form:** send the label that the schema asks for, and refuse one of another kind ([6a5b17e](https://github.com/middag-io/middag-php-ui/commit/6a5b17e0d6523278db36295f7250b6a6236b28de))
* **page:** read every list of the page in the same place ([4068b75](https://github.com/middag-io/middag-php-ui/commit/4068b75e8a9ca1473b52e242d38054b945939382))
* **page:** say that a text is also accepted where one entry may stand alone ([c93364d](https://github.com/middag-io/middag-php-ui/commit/c93364d6ef9bc529fe3f67424860ea945c246dbb))
* refuse a field with no label, and an order that the table does not declare ([11d5d50](https://github.com/middag-io/middag-php-ui/commit/11d5d504c6c25e8876c0e6583cc3762cb4f60075))
* **schema:** read the lists of what travels outside a page too ([0a97a7e](https://github.com/middag-io/middag-php-ui/commit/0a97a7e12248031a2835ecec5bcc521391893dc0))
* **schema:** refuse a map where the list would lose what its keys say ([4326ec3](https://github.com/middag-io/middag-php-ui/commit/4326ec354c93cafe0ec1809b9627f201123e30b2))
* **table:** show as active only an order that the table declares ([24f160c](https://github.com/middag-io/middag-php-ui/commit/24f160cc6dc038420dd8e243172f9db535a2ea50))


### Documentation

* **form:** say how a condition compares a field that holds a list ([b025ff6](https://github.com/middag-io/middag-php-ui/commit/b025ff62a16d8494c131c9a12f91c703301a4483))
* **form:** say how a condition compares, and that the html column carries formatted text ([743a82d](https://github.com/middag-io/middag-php-ui/commit/743a82daf1f66f68383b0c573a22056694e4bb41))

## [2.0.0-rc.15](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.14...v2.0.0-rc.15) (2026-12-28)


### ⚠ BREAKING CHANGES

* **table:** CrudBuilder::build() refuses an action removed with without(), PollConfig refuses a negative intervalMs or stopAfterMs, and
* **block:** BlockBuilder and RegionBuilder throw InvalidArgumentException for those values in metricCard() and emptyState().
* **schema:** Action, Confirmation, Column, FilterDefinition, Tab and FormStep throw InvalidArgumentException when the label is empty.
* **schema:** PageBuilderInterface::help() and RegionBuilderInterface metricCard() and emptyState() take a wider type, so an implementation widens its parameters. ChartSeries::$label and FormHeaderNode::$label may be a Translatable.
* **page:** PageBuilderInterface has one more method, allowedLinks(). A class that implements the interface without extending PageBuilder adds it.

### Features

* **block:** add the link_status cell, a list of links with a state ([7b7d56a](https://github.com/middag-io/middag-php-ui/commit/7b7d56a456ac62bc57db2cb87172938890d5c168))
* **form:** let an option say that it may not be chosen any more ([bbb845f](https://github.com/middag-io/middag-php-ui/commit/bbb845f2a53bd19cdf116cf7d2aafb8eeb32676c))
* **page:** let a page say what its links may open besides https and the site itself ([536fcc3](https://github.com/middag-io/middag-php-ui/commit/536fcc3491fda574ea5fd0be4e5cddf653668beb))
* **schema:** let every label carry a translation ([1e56d4e](https://github.com/middag-io/middag-php-ui/commit/1e56d4e4f4c49e192a9889cbe0012f86ed20af5b))
* **schema:** refuse an empty label in what the author writes ([a96e123](https://github.com/middag-io/middag-php-ui/commit/a96e123586604cbcda23a988e37e728480d3ea90))
* **table:** say what a CRUD page deletes ([a723c42](https://github.com/middag-io/middag-php-ui/commit/a723c4273574c69370d8e0ab5949d0c482a44240))


### Bug Fixes

* **block:** read what a database gives instead of refusing it ([47a8c7f](https://github.com/middag-io/middag-php-ui/commit/47a8c7f31cc470fdc8d70933c6f948134e38c78b))
* **block:** refuse a block that cannot be drawn, and draw an empty metric as a dash ([39d0332](https://github.com/middag-io/middag-php-ui/commit/39d03326fe939635e617fbc46083c347dc9db661))
* **block:** refuse an entry that the schema does not accept ([3ab91e9](https://github.com/middag-io/middag-php-ui/commit/3ab91e92a0b85147e1e9052d366e7955720ac2eb))
* **block:** refuse the second link and the ports that lead nowhere ([8199b1d](https://github.com/middag-io/middag-php-ui/commit/8199b1dacab878ebf85c2131de16f3c0b3eb7c2e))
* **schema:** keep an empty label from a record valid on the wire ([301f4fd](https://github.com/middag-io/middag-php-ui/commit/301f4fd8a5b06e05fc0277827587c7a63d6fc308))
* **shared:** read the value of a link field whose address is empty ([661dda8](https://github.com/middag-io/middag-php-ui/commit/661dda86cd2a07d4fc363cbd869390695547b8c2))
* **shared:** take a bad address out of a record, not the page ([a6e9ae3](https://github.com/middag-io/middag-php-ui/commit/a6e9ae3f5028b539904481b211447e77a869d9db))
* **table:** remove the buttons of a removed CRUD action, and refuse what cannot work ([43076c5](https://github.com/middag-io/middag-php-ui/commit/43076c5b10aa814eb55cf974f844a936352ba918))


### Documentation

* **block:** say which fields carry formatted text, and who sanitizes it ([d1cc1a7](https://github.com/middag-io/middag-php-ui/commit/d1cc1a71bddce09a516b126f115be00bf8de875d))

## [2.0.0-rc.14](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.13...v2.0.0-rc.14) (2026-12-23)


### Documentation

* say what the library does not defend against ([ee8d0ef](https://github.com/middag-io/middag-php-ui/commit/ee8d0ef43f5f6c0c5e7b61238ed582e93d98d449))

## [2.0.0-rc.13](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.12...v2.0.0-rc.13) (2026-12-18)


### Bug Fixes

* **api:** make the ProvidesJsonSchema trait public API ([2cec381](https://github.com/middag-io/middag-php-ui/commit/2cec38188983119566c09d96ed27366b54970332))
* **coverage:** count what the suite really runs (78,13% → 98,20%) ([45ad7d6](https://github.com/middag-io/middag-php-ui/commit/45ad7d6a1db9aba8626bd949fc681c51948128c7))
* **types:** resolve the six PHPStan level 8 findings ([e02ca87](https://github.com/middag-io/middag-php-ui/commit/e02ca871d2ecbca6ef07c4a87bfe51275bb5f474))


### Documentation

* **contributing:** record that the coverage floor is aggregate ([c5a9c12](https://github.com/middag-io/middag-php-ui/commit/c5a9c125abde5cf7e134660dfb950c5aed0e3a31))

## [2.0.0-rc.12](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.11...v2.0.0-rc.12) (2026-12-16)


### ⚠ BREAKING CHANGES

* **shared:** the `NotificationLevel` wire value `error` is now `danger`, and the PHP case `NotificationLevel::Error` is now `NotificationLevel::Danger`.

### Features

* **shared:** rename the NotificationLevel error case to danger ([e60dfbe](https://github.com/middag-io/middag-php-ui/commit/e60dfbef9dc9843bad25483fb8955772263feef9)), closes [#172](https://github.com/middag-io/middag-php-ui/issues/172)

## [2.0.0-rc.11](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.10...v2.0.0-rc.11) (2026-12-16)


### Features

* **action:** let a panel target name its record and carry its own URLs ([5f8de1e](https://github.com/middag-io/middag-php-ui/commit/5f8de1e204a529823e2d55f4ecae394afc132412))
* **form:** declare the date_range field value on the wire ([8a3661c](https://github.com/middag-io/middag-php-ui/commit/8a3661ca82c1e1cc4870a1e5689d7c5f7706c1f2))
* **wire:** declare the date_range field value, and let a panel target name its record ([e879b61](https://github.com/middag-io/middag-php-ui/commit/e879b61affbbf42175488e7bc6cbc56caadb4520))


### Documentation

* **form:** document the date_range value where the field is documented ([ac28333](https://github.com/middag-io/middag-php-ui/commit/ac28333bbb6f946dc12d06a8c97edd1ad32f0c4d))
* **readme:** correct the editable panel paragraph for the panel target ([e636512](https://github.com/middag-io/middag-php-ui/commit/e6365127af1412368eee1846ab1a1d38c1c86679))

## [2.0.0-rc.10](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.9...v2.0.0-rc.10) (2026-12-15)


### ⚠ BREAKING CHANGES

* **action:** drop the route target kind, the host resolves the URL

### Features

* **action:** drop the route target kind, the host resolves the URL ([914be4a](https://github.com/middag-io/middag-php-ui/commit/914be4a6cec8d0f54006433f5612725fcaa90ede))
* **routing:** name the seam that turns a route into the URL the wire carries ([8ec0e12](https://github.com/middag-io/middag-php-ui/commit/8ec0e123672a15288469f2c253c0026d46282586))


### Bug Fixes

* **schema:** say what {id} means in the entities map ([b245c37](https://github.com/middag-io/middag-php-ui/commit/b245c37a3ba4f26195b6b36d3199714916ed138f))
* **table:** emit CrudBuilder filters in the dense_table filter shape ([9e42ae9](https://github.com/middag-io/middag-php-ui/commit/9e42ae9786b6b8918778e22d004580e89e7dd448))
* **table:** emit CrudBuilder filters in the dense_table filter shape ([e37ae95](https://github.com/middag-io/middag-php-ui/commit/e37ae959dd6ebe5c48634596927cfb1c73484f3c)), closes [#169](https://github.com/middag-io/middag-php-ui/issues/169)
* **table:** write CRUD filters as the dense_table schema takes them ([a286b89](https://github.com/middag-io/middag-php-ui/commit/a286b894a659ebcc9f64104d64e3f754e1dae5bc))

## [2.0.0-rc.9](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.8...v2.0.0-rc.9) (2026-12-08)


### Features

* keep a server-mode dense_table key fit to name its query parameters ([66747a8](https://github.com/middag-io/middag-php-ui/commit/66747a8817f41c480e42ef8e9292f670d2d97fc9))


### Bug Fixes

* refuse a shared table key anywhere in the page tree and an empty CRUD slug ([ff91072](https://github.com/middag-io/middag-php-ui/commit/ff910728ea56287d16752cacae787d9f8cafc3dc))


### Documentation

* state the table query parameters and accept UI-004 ([4e3da0b](https://github.com/middag-io/middag-php-ui/commit/4e3da0b8dcc185e1159a2638b43f07bbb5fce592))

## [2.0.0-rc.8](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.7...v2.0.0-rc.8) (2026-12-04)


### Consumer impact

* **Date hints:** the `props` of a `date` or `datetime` field may carry `min`, `max` and `step` in the format of the native input (ISO bounds; `step` in days for `date`, in seconds for `datetime`). The change is additive on the wire; the schema compat gate against rc.7 passes without an exception.
* **Behaviour change in `FormFieldNode`:** building a `date` or `datetime` field with a hint out of that format now throws `InvalidArgumentException`. That covers a numeric `min` or `max`, an ISO value with a zone (such as a trailing `Z`), the bound form of the other component, the year 0000, a non-finite or non-positive `step`, a fractional `step` on `date`, and a `min` after `max`. In rc.7 these props passed unchecked.


### Features

* min, max and step date hints on date and datetime fields ([1936c5f](https://github.com/middag-io/middag-php-ui/commit/1936c5f6307b2df23ca4c98e80225337762dbebb))
* refuse year 0000 and non-finite steps in the date hints ([9b4df58](https://github.com/middag-io/middag-php-ui/commit/9b4df585e34b8840d1f39d2f0a941aeaead92e76))

## [2.0.0-rc.7](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.6...v2.0.0-rc.7) (2026-12-04)


### Consumer impact

* **Flash messages:** each level (`success`, `error`, `info`, `warning`) is a non-empty list of strings, the shape of Symfony's `FlashBag::all()`. A bare string is not accepted.
* **camelCase wire keys, no alias:** `csrfToken`, `visibleWhen`, `hiddenWhen`, `requiredWhen`, `disabledWhen`, `loadingWhen`, `disabledReasonField`. `SharedProps` and `FieldPropsBase` accept only camelCase keys (a host-defined shared prop may be namespaced with dots).
* **URL fields:** every URL that reaches the wire, block data and meta included, rejects `javascript:`, `data:` and `vbscript:`; builders and value objects throw `InvalidArgumentException`.
* **Form rules:** `pattern` has no delimiters or flags; `FormInterface::validated()` returns only the keys declared by the schema; `Translatable` and `FieldMessage` params are name-keyed without delimiter; an optional empty field is sent as `null` or omitted, never `''`.
* **Builders:** every block builder takes an optional last `title`; `PageBuilder` and `CrudBuilder` take `entities()`. A class that implements `RegionBuilderInterface`, `PageBuilderInterface` or `CrudBuilderInterface` adds them.
* **Schema:** every enum carries `x-enum-policy` (`open` or `control`); `x-contract-version` stays `2`.
* **Client packages:** read this contract with `@middag-io/react` 0.57.0 and `@middag-io/ui-contracts` 0.8.0.


### Features

* block builders take an optional title and page builders take an entity route map ([19accf4](https://github.com/middag-io/middag-php-ui/commit/19accf413c7577ca16f2bc02ba44178a76bd6747))
* camelCase wire keys ([c30cc3b](https://github.com/middag-io/middag-php-ui/commit/c30cc3b8fc20322226e0c086ce3a3ffa825bd599))
* entity route maps are checked when they are set ([03b25e7](https://github.com/middag-io/middag-php-ui/commit/03b25e7c88e37f5ec3f2ed2fb63b7eb290483907))
* every URL field rejects unsafe schemes ([bff444e](https://github.com/middag-io/middag-php-ui/commit/bff444e2f5b66d2669171d2043c239b8e0409b89))
* fix wire rules in the contract and annotate enum evolution in the schema ([6da6d83](https://github.com/middag-io/middag-php-ui/commit/6da6d83ed9112eb9e25051e30cb48da43c84ba48))
* flash messages carry a list per level ([6c88bae](https://github.com/middag-io/middag-php-ui/commit/6c88bae14141d91346c2ae49859ad2141a0b7316))
* guard every URL field in block data, endpoints and form props ([b4a3931](https://github.com/middag-io/middag-php-ui/commit/b4a393101ab15a96301a8dc6745dd8f47d151b3a))
* guard the action result redirect, the form panel action and the help link like every URL ([3f4b220](https://github.com/middag-io/middag-php-ui/commit/3f4b2208cc915f5dc081436c8d72a801b5fd99eb))
* open wire objects accept only camelCase keys ([4f4e953](https://github.com/middag-io/middag-php-ui/commit/4f4e9531aaac68de24359738434692a1a3a10407))
* **schema-compat:** a stale exception only warns on push, schedule and manual runs ([59312a0](https://github.com/middag-io/middag-php-ui/commit/59312a0bddca03150deef70bfcfb541e0b1b1566))
* **schema-compat:** align the policy rules with the client and add shared conformance vectors ([5bb1769](https://github.com/middag-io/middag-php-ui/commit/5bb1769c705720a5964249ba137a8341651f8ca1))
* **schema:** add the schema compatibility gate against the latest tag ([e9aecb2](https://github.com/middag-io/middag-php-ui/commit/e9aecb23a0e5346207ba5f7c0c7155f4263d8656))


### Bug Fixes

* entity route maps with non-string keys are refused ([78ed0e0](https://github.com/middag-io/middag-php-ui/commit/78ed0e01cb19d58623f5fd6a2d5212ad031a9f95))
* **schema-compat:** fail an exception keyed to a tag other than the base ([6d3d292](https://github.com/middag-io/middag-php-ui/commit/6d3d29206c92329230c775b09e9d3d776b99ce2d))
* **schema-compat:** report a widened type, new alternatives and an if/then on an existing value ([aae5b87](https://github.com/middag-io/middag-php-ui/commit/aae5b87863262773402b2a90315fac309139dbd0))


### Documentation

* assertTree walks arrays, stdClass and JsonSerializable values ([51904d0](https://github.com/middag-io/middag-php-ui/commit/51904d0e2adbca5ebbc77c3eb118080f08b031ce))
* describe how FlashMessages::fromArray treats a level that is an array ([050d3b7](https://github.com/middag-io/middag-php-ui/commit/050d3b7ed69cba8b1b9900f5a859004723d4d822))
* describe the compatibility gates in the README and the policy rules in CONTRIBUTING ([e97ec0c](https://github.com/middag-io/middag-php-ui/commit/e97ec0cb3b580fbcd4813e7a8d0bce32e76a2bbb))
* describe the pull request gates and the schema compat gate ([b8baa67](https://github.com/middag-io/middag-php-ui/commit/b8baa677718ab568a8ba984ed6ff938813c052a9))
* document the v2 contract: security, the Symfony relation and the wire rules ([6ad5034](https://github.com/middag-io/middag-php-ui/commit/6ad50349aac8af51a056540c71af37f5f5288a56))
* say entity map patterns are validated at build() ([e8389b3](https://github.com/middag-io/middag-php-ui/commit/e8389b362f78a9f297f6857728c847ba3b5f78f2))
* the contributing guide states only the 2.0.0 rules ([cdb19c8](https://github.com/middag-io/middag-php-ui/commit/cdb19c81bf29ce12a49468c2ae48576df19c1a50))
* the purity gate is an allowlist ([254382f](https://github.com/middag-io/middag-php-ui/commit/254382fc2668c1932b8d81c007904bbe8acfe9ab))
* the schema compat gate by event, and clearing the previous base's exceptions ([bb3f9f6](https://github.com/middag-io/middag-php-ui/commit/bb3f9f6ce6ce11fe8663cf9a138dd4c94b003cbb))

## [2.0.0-rc.6](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.5...v2.0.0-rc.6) (2026-12-03)


### Features

* let emptyState() set the block title ([baa14b1](https://github.com/middag-io/middag-php-ui/commit/baa14b1e8af5ca9d243cb7dc2b347a27c9f5bdb0))


### Documentation

* add UPGRADING.md with the clean cut at 2.0.0 ([5c0c944](https://github.com/middag-io/middag-php-ui/commit/5c0c944fe1f40c60d4ef11807951b68e02dc8cef))
* say that a client may reject an envelope by its version ([3178d8e](https://github.com/middag-io/middag-php-ui/commit/3178d8ec008ccd224b4d354e8a7e8171bea67a81))

## [2.0.0-rc.5](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.4...v2.0.0-rc.5) (2026-12-03)


### Features

* carry the duration units and default unit on the wire ([99e1165](https://github.com/middag-io/middag-php-ui/commit/99e11654df6ff1ff14d8472a8a6f6f475f2d8cf1))
* DateTime case names, the strip accent from Tone, the full condition operator catalogue and the page drawer width rule ([3aa2d91](https://github.com/middag-io/middag-php-ui/commit/3aa2d9113c5f01b7498c986638e6c7d9702be4d5))
* give ConditionOperator the wire values of the form condition operators ([e39c67c](https://github.com/middag-io/middag-php-ui/commit/e39c67cf06b4355448e789df5474bde3189b7e09))
* let a panel action target request a Size ([c955ac8](https://github.com/middag-io/middag-php-ui/commit/c955ac82bdaccf768d83914b46c833751db6cb11))
* one open Tone vocabulary under the tone key for every status colour ([4e20f25](https://github.com/middag-io/middag-php-ui/commit/4e20f25e9ccf3760cad7d8cee3a39c7cb44ab568))
* rename ModalSize to Size and add the xs and xl steps ([a94560a](https://github.com/middag-io/middag-php-ui/commit/a94560aca6e536ddc954c46059f6b0006b4c8277))
* snake_case empty state variants, ValueFormat::DateTime and a naming rule for visual vocabularies ([2944644](https://github.com/middag-io/middag-php-ui/commit/2944644ceaaeb46ac8ee5b9c65f77bed3a2cdb59))
* type the confirmation intent as ActionIntent ([baa8c69](https://github.com/middag-io/middag-php-ui/commit/baa8c6953ee6de22e911374c76b728f69f122c98))
* type the navigation node tone and badge emphasis ([086685f](https://github.com/middag-io/middag-php-ui/commit/086685ffaa0f72a75a1cae733e07e965c4fd94e4))


### Documentation

* list the navigation node among the Tone users and check the confirmation intent in the CRUD actions ([84e31b6](https://github.com/middag-io/middag-php-ui/commit/84e31b648c011e7b6c46bbf67e83e760e0d667be))
* one format for the matches pattern and the truthy, falsy and empty rules of form conditions ([e80d6f1](https://github.com/middag-io/middag-php-ui/commit/e80d6f15b071b48e417da8844d21c68960819532))
* state the {id} placeholder of the page entities map and keep client hints out of the promise ([5583f2d](https://github.com/middag-io/middag-php-ui/commit/5583f2dc9900d100b331c78b20d0d5c42eb86e10))
* state the value formats of the richtext, time, duration and autocomplete fields ([02af597](https://github.com/middag-io/middag-php-ui/commit/02af597ed74b41475c0030621e78542e98f6a6f5))

## [2.0.0-rc.4](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.3...v2.0.0-rc.4) (2026-12-02)


### Bug Fixes

* refuse a negative notification timeout ([dc07cb7](https://github.com/middag-io/middag-php-ui/commit/dc07cb78fb7dfaafccc20969d5930cd315460a12))
* state the unit of a notification timeout in the schema and the docblock ([e5ed013](https://github.com/middag-io/middag-php-ui/commit/e5ed0134c7e0215ae338184f33ecce9dae89ea6c))


### Documentation

* describe the navigation drill-down, collapsible and badge as client shell hints ([01b7486](https://github.com/middag-io/middag-php-ui/commit/01b748602e5ba90785fdfb10c4d2ba5f8ba8d8bd))
* list every cross-package seam with its owner and the consumer tolerance rules ([c6d1096](https://github.com/middag-io/middag-php-ui/commit/c6d10965d67dae00aff5e174d786b95b85d07a01))
* say that a feat commit needs an open window and drop the 1.x column ([09b12b8](https://github.com/middag-io/middag-php-ui/commit/09b12b848e4e1f60dc8dff5c1fd74956ecc79c18))
* say which client renders the editable panel and which only carries it ([070060b](https://github.com/middag-io/middag-php-ui/commit/070060b00fb7b279b5ea076696833575d38b2257))
* use the real enum cases in the README examples and check them in a test ([68623cf](https://github.com/middag-io/middag-php-ui/commit/68623cf66ebdd8466b4344ab3474657f3d41dbd9))

## [2.0.0-rc.3](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.2...v2.0.0-rc.3) (2026-12-02)


### Features

* **action:** add a modal target that carries blocks ([7a6d31b](https://github.com/middag-io/middag-php-ui/commit/7a6d31b639cd7c6fc53552d007bd20d524a3ace2))
* bind block data to the typed payloads before 2.0.0 ([1411fdb](https://github.com/middag-io/middag-php-ui/commit/1411fdb90f0c2a7629f8424c00ddc45e3daa30ad))
* **block:** bind block data to its typed payload and add the form_panel payload ([8358c92](https://github.com/middag-io/middag-php-ui/commit/8358c928d3215bea1c9849e573aed68a0fa7b020))
* builder interfaces match their classes ([ff48d11](https://github.com/middag-io/middag-php-ui/commit/ff48d1175a9498921442161f4e9289207e143536))
* make jsonSchema() an explicit public API ([c983e94](https://github.com/middag-io/middag-php-ui/commit/c983e94383ce0fb8404c6b7f5531971c5f1b1995))
* publish the page props as a schema root ([5112457](https://github.com/middag-io/middag-php-ui/commit/5112457987814a79360bdd4a0041025230f117de))
* put the major version in the schema id path ([f5e75dd](https://github.com/middag-io/middag-php-ui/commit/f5e75ddcc78ff2f31dde567f4be5fbab97a52983))
* **table:** CrudBuilder show uses the sidebar layout with main and aside regions ([698d891](https://github.com/middag-io/middag-php-ui/commit/698d8918b2082a5bdd82d426b08bab822f786434))


### Bug Fixes

* a form panel accepts no errors serialized as an empty list, as it does for values ([93289cf](https://github.com/middag-io/middag-php-ui/commit/93289cf170b17127609328f2de621792cc89a3fa))
* reject values the published schema does not allow ([963c36c](https://github.com/middag-io/middag-php-ui/commit/963c36c2878f5330130501f9fb7b297c940aeb59))
* the published page meta accepts the keys a subclass adds, and the form step schema says it is outside the promise ([ce78a45](https://github.com/middag-io/middag-php-ui/commit/ce78a45f85df5240c3fbdd6563f19860a9ede890))


### Refactoring

* keep PageMeta open for subclasses that add keys ([2621d0f](https://github.com/middag-io/middag-php-ui/commit/2621d0f1c0a61cd6d55d2f9f1abeace3798f8ada))
* make the descriptor value objects final ([a807459](https://github.com/middag-io/middag-php-ui/commit/a807459ad005712b1e05ce5ad69852940ec8c6a4))
* mark the partial-update wire shapes as provisional ([657ea71](https://github.com/middag-io/middag-php-ui/commit/657ea716bc049e9a12bd9ec5d99b04dd8f068ca0))
* move multi-step forms outside the support promise ([930759c](https://github.com/middag-io/middag-php-ui/commit/930759cf57364cdf2179bb68711ffa37e42a1b77))
* move the unused PageMeta and layout marker interfaces out of the public surface ([816b684](https://github.com/middag-io/middag-php-ui/commit/816b68431f6e975e272308727e72c0a70c9253ae))
* open the card grid variant to any string ([d6f6779](https://github.com/middag-io/middag-php-ui/commit/d6f67799a5b6fe46a94e2271e0a5e1599db201a3))


### Documentation

* ActionInterface is the implementable marker interface ([66078d8](https://github.com/middag-io/middag-php-ui/commit/66078d8cbcc67d99dd64e8be9b5f142455e0741e))
* builders are a call surface for every builder, value objects are final ([9342bf3](https://github.com/middag-io/middag-php-ui/commit/9342bf34b1e47fe0b85d26ced0e5e053d5357900))
* classify the enums on the wire in three groups ([8b66ad2](https://github.com/middag-io/middag-php-ui/commit/8b66ad258402c318e6c1aa55bfd8e4d55100caf8))
* classify the PHP-only enums as input catalogues or control enums ([1b2d3b9](https://github.com/middag-io/middag-php-ui/commit/1b2d3b96f0b4d5f39bdd6d1d676fa269405cf2c3))
* describe the block loading hints by behaviour ([f547913](https://github.com/middag-io/middag-php-ui/commit/f5479138bb9748a01e589df148ad336be4127efb))
* document product as the default shell ([d4aa31d](https://github.com/middag-io/middag-php-ui/commit/d4aa31d901b960d68872625a98ae73a2204ef585))
* list the modal action target and classify the modal size as an open vocabulary ([2c1da6f](https://github.com/middag-io/middag-php-ui/commit/2c1da6f220a3a18ee9e8d27d66b410194599db51))
* parameter names of public methods are part of the contract ([cac2c8c](https://github.com/middag-io/middag-php-ui/commit/cac2c8ca543c8effb85d3868b503e8faf7ebe0ba))
* the navigation registry follows the builder rule ([5b86137](https://github.com/middag-io/middag-php-ui/commit/5b8613792cdc55ae8bc11387bbc354091f09367a))
* the stability table points to the builder and value object rules ([0c4e807](https://github.com/middag-io/middag-php-ui/commit/0c4e807e7cd1014c632bb20af3ae340560cd056e))

## [2.0.0-rc.2](https://github.com/middag-io/middag-php-ui/compare/v2.0.0-rc.1...v2.0.0-rc.2) (2026-11-25)


### Features

* declare a static return type on the PageBuilder and CrudBuilder factories ([2f139fc](https://github.com/middag-io/middag-php-ui/commit/2f139fc9ff5748ec8ac9fd7bb3f8467e0d4f3952))
* let PageBuilder and CrudBuilder subclasses use the static factories ([8c6c13f](https://github.com/middag-io/middag-php-ui/commit/8c6c13fca6c990858f7e571c05054e65203420e2))
* name the open block data enums and accept empty PHP maps ([e9eb00e](https://github.com/middag-io/middag-php-ui/commit/e9eb00efd404f4e840fd6b4333b6c953574521aa))
* schema-only value objects for block data ([d2c8ca6](https://github.com/middag-io/middag-php-ui/commit/d2c8ca6ee43d6b5483407fe2e3fd3cbf7aa346da))


### Bug Fixes

* drop the {slug}_page alias promise from the page docblocks ([1c11697](https://github.com/middag-io/middag-php-ui/commit/1c1169797132cc8ea727be6cc97f5cad944403dd))
* keep help and inspector in the PageContract built by build() ([1f3507c](https://github.com/middag-io/middag-php-ui/commit/1f3507c11492ae86ff57aad26fcd1755fb7dfcb5))
* make the schema-only block data classes final ([e2d4f11](https://github.com/middag-io/middag-php-ui/commit/e2d4f119fb5fdf2c57f88acd5415262e21a2cff3))

### Consumer impact

- Additive contract only: the three schema bundles gain 39 definitions and properties, nothing is renamed, removed or narrowed (contract compat check: additive, 0 breaking). `FormSchemaNode` and `FormErrors` are unchanged.
- New schema-only `@api` classes for the block payloads the React client renders (`*BlockData` and their nested shapes, `EmptyStateDef`, `Action\ConditionalAction`) and new open enums `CardGridVariant`, `DeltaDirection`, `StatusStripTone`, `EmptyStateVariant`, `TimestampFormat`, `StatusIntent`, `ConditionalActionVariant`. They are standalone definitions: `BlockDescriptor.data` keeps its open shape. Payloads that PHP serializes as an empty array (`[]`) are accepted where an empty map is meant.
- New optional trailing builder parameters: `metricCard(deltaDirection:)`, `emptyState(ctaSecondary:)`, `statusStrip(score:)`, `activityTimeline(limit:)`, also on `RegionBuilder` and `RegionBuilderInterface`. Third-party implementers of `RegionBuilderInterface` add them (builders are a call surface, see API-STABILITY.md).
- `PageContract` gains optional `help` and `inspector` slots, and `PageBuilder::build()` now keeps them instead of dropping them silently. `toProps()` is unchanged.
- `PageBuilder` and `CrudBuilder` constructors are `protected`, and their static factories use `new static` and declare a `static` return type, so subclasses get their own type. Pages that `CrudBuilder` builds internally are still plain `PageBuilder` instances.
- The docblocks no longer promise a `{slug}_page` alias.
- No dependency range change.

## [2.0.0-rc.1](https://github.com/middag-io/middag-php-ui/compare/v1.15.0...v2.0.0-rc.1) (2026-11-24)


### Miscellaneous

* cut the first 2.0 release candidate ([6f2a810](https://github.com/middag-io/middag-php-ui/commit/6f2a810d01cfb1127fa84067ce6177c4f02ce8c5))

### Consumer impact

- No PHP API or wire change since 1.15.0: `src/` and `schema/` are those of 1.15.0, and `x-contract-version` stays `"2"`.
- This is a release candidate. Composer installs it only when the root project allows the `rc` stability (for example `minimum-stability: dev` with `prefer-stable: true`) and the constraint names it, such as `^2.0.0-rc.1`. A root that does not allow prereleases stays on 1.x until 2.0.0.
- 2.0.0 is the first supported release, and the cut from the unsupported 1.x line is clean: there is no deprecation cycle. A 1.x consumer applies the consumer impact entries of this changelog up to 1.15.0. The last breaking one is 1.14.0: `PageResources`, `PageResourcesInterface`, `Branding`, `ResourcePatch` and the `resources` slot are removed, `FieldError` accepts the `FieldMessage` form, and `NavigationRegistryInterface` changed its signatures.
- Depend only on `@api` types, as `API-STABILITY.md` states, and require `middag-io/ui` with `^2.0` once 2.0.0 is final.
- From this candidate the version family is frozen: until 2.0.0 only fixes land, released as `2.0.0-rc.N`.

## [1.15.0](https://github.com/middag-io/middag-php-ui/compare/v1.14.1...v1.15.0) (2026-11-24)


### Features

* support PHP 8.6 ([46168af](https://github.com/middag-io/middag-php-ui/commit/46168af25a04ff6d3a2397511ec1c8574d52a10f))


### Documentation

* reword the toProps docblock so it holds no API tag ([e7f2012](https://github.com/middag-io/middag-php-ui/commit/e7f2012c63b26b8fc6022ed1f7a7afdc9c449147))

### Consumer impact

None; PHP 8.6 is now tested.

## [1.14.1](https://github.com/middag-io/middag-php-ui/compare/v1.14.0...v1.14.1) (2026-11-24)


### Documentation

* title AGENTS.md after its own file name ([a58ab5d](https://github.com/middag-io/middag-php-ui/commit/a58ab5dc73b359f701f1327c544d63fc59359f70))

## [1.14.0](https://github.com/middag-io/middag-php-ui/compare/v1.13.1...v1.14.0) (2026-11-23)


### Features

* **form:** add FormErrorBags for error-bag scoped errors ([3389c02](https://github.com/middag-io/middag-php-ui/commit/3389c02d46ee0b94522ae791a0f337f399fdb48d))
* **form:** carry structured field messages in FieldError ([8cfd8a4](https://github.com/middag-io/middag-php-ui/commit/8cfd8a432ee2fa0d6306d6234b9ae66b26d2ab4a))
* **navigation:** let the registry take what NavigationNode carries ([2dc4bb2](https://github.com/middag-io/middag-php-ui/commit/2dc4bb27428b5ea16edd36cb4e8fa816b8e8341e))
* **region:** add ctaHref to RegionBuilderInterface::emptyState() ([6d4984f](https://github.com/middag-io/middag-php-ui/commit/6d4984f4dad3f5157ef145218f17e9131b723c2b))
* remove PageResources, PageResourcesInterface and Branding ([c747049](https://github.com/middag-io/middag-php-ui/commit/c747049e8fbff8835afb95d384cc7a641fa7ad63))
* remove ResourcePatch and the resources slot ([8c5ee93](https://github.com/middag-io/middag-php-ui/commit/8c5ee937ee547788ab338086a1d78d0a53156958))


### Bug Fixes

* **form:** serialize structured error arrays through FieldMessage ([16bdb7b](https://github.com/middag-io/middag-php-ui/commit/16bdb7b2766ab2531ee4356da16451b0023a4cb9))


### Documentation

* clarify that each FormErrors value is a FieldError ([b2e5a09](https://github.com/middag-io/middag-php-ui/commit/b2e5a09a586870b0f91747628848405f7d296135))
* describe the ui 1.14 navigation registry and error bags in the README ([da857e9](https://github.com/middag-io/middag-php-ui/commit/da857e97043a92d5d4cadfaeb5d765c2a7b6231f))
* state the builder subclassing policy ([f906cf4](https://github.com/middag-io/middag-php-ui/commit/f906cf417c69b414051f549c8a436a42119624d4))

### Consumer impact

- **Removed:** `ResourcePatch`, `PageResources`, `PageResourcesInterface`, `Branding`, `Fragment::withResources()` and the `resources` property on `ActionResult`, `Fragment` and `PageContract` (wire and PHP). `PageContract::__construct()` loses `$resources`: `$notifications` moves to position 4 and `$entities` to 5; use named arguments. `ActionResult::__construct()` loses `$resources` too.
- **FieldError widened:** a field error is a string, a `FieldMessage` (`{message, key, domain, params?}`; `params` omitted when empty) or a list of either. Clients must accept the object form. `FormErrors` always encodes as a JSON object, also for numeric field names.
- **SharedProps.errors:** `FormErrors` or the new `FormErrorBags` (bag name to `FormErrors`, sent with `X-Inertia-Error-Bag`); the schema is `anyOf [FormErrors, FormErrorBags]`.
- **NavigationRegistryInterface (implementable, frozen for 2.x):** `group()`/`section()` take `string|Translatable $label` and the optional `entityType`, `badgeVariant`, `statusColor`; `item()` takes a nullable `$route` plus `target` and an external `href` (exactly one of route or href). Implementations must match parameter names and order.
- **NavigationNode** rejects an `href` with a `javascript:`, `data:` or `vbscript:` scheme (`InvalidArgumentException`).
- **RegionBuilderInterface::emptyState()** gains `?string $ctaHref = null`. Builders are a call surface: `BlockBuilder` and `RegionBuilder` may be subclassed only without declaring or overriding members.
- `x-contract-version` stays `"2"`. Pair with `middag-io/core` 1.56 or later; core 1.55 and older still pass `resources:`.

## [1.13.1](https://github.com/middag-io/middag-php-ui/compare/v1.13.0...v1.13.1) (2026-11-23)


### Documentation

* describe NavigationTree and shared props in the README ([ca58ea5](https://github.com/middag-io/middag-php-ui/commit/ca58ea590885514ed996a3b288d9cb8ad6a8a0b8))

### Consumer impact

No consumer impact: documentation-only release.

## [1.13.0](https://github.com/middag-io/middag-php-ui/compare/v1.12.0...v1.13.0) (2026-11-23)


### Features

* add shared props and navigation tree value objects ([9ab3dd9](https://github.com/middag-io/middag-php-ui/commit/9ab3dd9f551645e81dd3d3998ba8340b29af81a0))


### Bug Fixes

* discard empty and whitespace-only flash messages ([1d47a06](https://github.com/middag-io/middag-php-ui/commit/1d47a06bcd99c06a73bb9666945db161b3c09f91))
* emit empty PageResources featureFlags as a JSON object ([a81d753](https://github.com/middag-io/middag-php-ui/commit/a81d7532e94c6c872c96b871d6f55270e62a2522))


### Refactoring

* drop preferences from ResourcePatch and remove UserPreferences ([62b6f0d](https://github.com/middag-io/middag-php-ui/commit/62b6f0df6b52358db2149d2cd5b4a07aa0a3945e))
* satisfy rector on the flash message normalizer ([00c1a67](https://github.com/middag-io/middag-php-ui/commit/00c1a678d2776b450e9587a261efb47698af63c2))


### Documentation

* describe the shared-MAJOR family in the README ([0836ad4](https://github.com/middag-io/middag-php-ui/commit/0836ad4d61656103ee96bf68c1226f1134ac20bd))
* fix the fragment version example and the ResourcePatch wording ([b974c58](https://github.com/middag-io/middag-php-ui/commit/b974c58444f699c90c264b7cfe4a041bb56f0e5d))

### Consumer impact

Breaking for hosts and implementors, shipped as a MINOR before 2.0. `NavigationRegistryInterface::build()` now returns a `NavigationTree` (`tree`, `activeKey`, `footer`), so implementors must build it and callers can no longer index the result as an array. `NavigationNode` gains the optional `entityType`, `badgeVariant`, `statusColor` and `target`. The new `SharedProps`, `SharedAuth`, `SharedTheme` and `FlashMessages` value objects and the `shared-props.json` bundle describe the shared props; the session now travels only there, so `PageResources` loses `user`, `capabilities` and `preferences`, `ResourcePatch` keeps only `featureFlags`, and `UserPreferences` is removed. Empty maps serialize as `{}`. `ContractEnvelopeInterface::VERSION` is now `'2'`. `Identity.id` is a string and the capability and role lists are validated.

## [1.12.0](https://github.com/middag-io/middag-php-ui/compare/v1.11.0...v1.12.0) (2026-11-23)


### Features

* restrict form_panel schema to FormSchemaNodeInterface nodes ([588bcb2](https://github.com/middag-io/middag-php-ui/commit/588bcb2c78b5511e1c2d0561400e9f19a65d4109))


### Documentation

* state the enum evolution policy in API-STABILITY ([945fe84](https://github.com/middag-io/middag-php-ui/commit/945fe84093baa38cda10a9f6b247677c485fa993))

### Consumer impact

`BlockBuilder::formPanel()` and `RegionBuilder::formPanel()` now accept only `list<FormSchemaNodeInterface>`; a loose array raises a `TypeError`. Callers must build `FormFieldNode`, `FormSectionNode`, `FormGroupNode` or `FormHeaderNode` (framework 1.21 emits them). The emitted wire schema is unchanged. `API-STABILITY.md` now states the enum evolution policy.

## [1.11.0](https://github.com/middag-io/middag-php-ui/compare/v1.10.3...v1.11.0) (2026-11-23)


### Features

* **form:** let section labels be translatable or null and add richtext, time and autocomplete components ([1b05752](https://github.com/middag-io/middag-php-ui/commit/1b0575287acbb1c6f3717140d1adb153e8239aaf))


### Bug Fixes

* append new form components at the end of the schema lists ([55469e4](https://github.com/middag-io/middag-php-ui/commit/55469e4d06fc247dd6da9db13123e00fd3d1142e))


### Documentation

* align hook and template wording with the shared-MAJOR policy ([63fa126](https://github.com/middag-io/middag-php-ui/commit/63fa126621c47fe2dd2002f0339fe7df800937c2))
* apply the uniform security policy text ([c14dc3a](https://github.com/middag-io/middag-php-ui/commit/c14dc3a350258dce4042a54da3ca1c57be52dd22))
* apply the version-family support policy ([13b15f5](https://github.com/middag-io/middag-php-ui/commit/13b15f59394989b509b03c43895cd001b9a14706))
* drop decision-record numbering and private docs repo from AGENTS.md ([7e3f68a](https://github.com/middag-io/middag-php-ui/commit/7e3f68ab6ace7916adbc535bef0d8a06ffdd93cf))


### Consumer impact

* Additive: `FormComponent` gains the `richtext`, `time` and `autocomplete` cases, appended at the end of the schema lists. `FormSectionNode` label now accepts a `Translatable` or null. Existing serialized output is unchanged.
* Schema files are regenerated (additive only).
* The contracts mirror notification is skipped for prerelease tags.
* New API stability tag test: every type in `src` carries exactly one of `@api` or `@internal`.
* Documentation: SECURITY and policy docs updated (uniform security policy text, version-family support policy).

## [1.10.3](https://github.com/middag-io/middag-php-ui/compare/v1.10.2...v1.10.3) (2026-11-20)


### Bug Fixes

* **block:** send the empty-state call-to-action as an object ([60628e2](https://github.com/middag-io/middag-php-ui/commit/60628e28aa947928bdc6bc5ed364bb5a039dd076))
* **block:** send the empty-state call-to-action as an object ([84b1047](https://github.com/middag-io/middag-php-ui/commit/84b104763db0ced4bbc165eb546bda912ff22c58))

## [1.10.2](https://github.com/middag-io/middag-php-ui/compare/v1.10.1...v1.10.2) (2026-11-19)


### Documentation

* point the security contact to security@middag.io ([9a17d05](https://github.com/middag-io/middag-php-ui/commit/9a17d053a38cc549b22921fadd7f07adac082da0))
* point the security contact to security@middag.io ([96874a5](https://github.com/middag-io/middag-php-ui/commit/96874a5c6c06283a2ea3b63d308221fef93b7912))

## [1.10.1](https://github.com/middag-io/middag-php-ui/compare/v1.10.0...v1.10.1) (2026-11-16)


### Bug Fixes

* emit the active sort in the CrudBuilder index table data ([61f19d3](https://github.com/middag-io/middag-php-ui/commit/61f19d3505e08b94155e7aaeedd41f3919d82348))

## [1.10.0](https://github.com/middag-io/middag-php-ui/compare/v1.9.0...v1.10.0) (2026-11-16)


### Features

* CrudBuilder row action targets, column variants and multi-region pages ([cc5587a](https://github.com/middag-io/middag-php-ui/commit/cc5587a812292f1b70e28a1ab7365cbe42e147a8))

## [1.9.0](https://github.com/middag-io/middag-php-ui/compare/v1.8.4...v1.9.0) (2026-11-16)


### Features

* add RegionBuilder::poll() to attach a PollConfig to a block ([31bb12b](https://github.com/middag-io/middag-php-ui/commit/31bb12b14afb6e5c6d9589bf9393731114bf1e5f))

## [1.8.4](https://github.com/middag-io/middag-php-ui/compare/v1.8.3...v1.8.4) (2026-11-16)


### Documentation

* mark ProvidesJsonSchema and Schema as internal in API stability ([988824d](https://github.com/middag-io/middag-php-ui/commit/988824de97c2b899e59c534a59efac7a1aedaa5e))

## [1.8.3](https://github.com/middag-io/middag-php-ui/compare/v1.8.2...v1.8.3) (2026-11-16)


### Documentation

* point governance refs to the public docs and drop the architecture stub ([aa408ef](https://github.com/middag-io/middag-php-ui/commit/aa408ef24b52bc08568bddfc8a68f1efdf36b933))

## [1.8.2](https://github.com/middag-io/middag-php-ui/compare/v1.8.1...v1.8.2) (2026-11-16)


### Documentation

* rewrite API-STABILITY.md for the 2.0.0 support model ([ea89f41](https://github.com/middag-io/middag-php-ui/commit/ea89f41df77774bdc5b27d598b2b95c8a5597702))

## [1.8.1](https://github.com/middag-io/middag-php-ui/compare/v1.8.0...v1.8.1) (2026-11-16)


### Documentation

* point the architecture copies to the hub and add help and status ([61567af](https://github.com/middag-io/middag-php-ui/commit/61567af0f37be650086037f392b77c6be2901988))

## [1.8.0](https://github.com/middag-io/middag-php-ui/compare/v1.7.0...v1.8.0) (2026-11-16)


### Features

* carry a pending upload as a neutral uploadToken ([126c02d](https://github.com/middag-io/middag-php-ui/commit/126c02d0e14d2b89c76a0105d0b81febae05c638)), closes [#64](https://github.com/middag-io/middag-php-ui/issues/64)


### Refactoring

* apply the PHP 8.3 Rector set ([64feff7](https://github.com/middag-io/middag-php-ui/commit/64feff7ebc7a973cd96fa3d95f7e21d3aa858a61))


### Documentation

* align versioning docs with the version family ([484c710](https://github.com/middag-io/middag-php-ui/commit/484c7103eb0dad812f74c5b5b11de387495e0227))
* **decisions:** fix UI-001 review findings and guard runtime deps ([4e881ad](https://github.com/middag-io/middag-php-ui/commit/4e881ad9986f466d6f0e1160ff7854ab7803e5df))
* **decisions:** rewrite UI-001 and UI-002 as architecture decisions ([175afec](https://github.com/middag-io/middag-php-ui/commit/175afec1dc754d687d96eaaa16b5437bf0b3eb21))
* drop pre-v2 deadline text ([69f8b59](https://github.com/middag-io/middag-php-ui/commit/69f8b595bd2a6e69e83c7fcde07a619013ed09b1))
* state the html() stance and the file value in the README ([e5a1ae0](https://github.com/middag-io/middag-php-ui/commit/e5a1ae05532ebafecc40dd8cae713b1bf74fbabe))
* tighten the 1.x break rule and the window notes ([ad7f018](https://github.com/middag-io/middag-php-ui/commit/ad7f018cbc79c08a0d09ac2336f60e2543523e1b))

## [1.7.0](https://github.com/middag-io/middag-php-ui/compare/v1.6.0...v1.7.0) (2026-09-16)


### Features

* **page:** Tab accepts an optional disabled flag ([f901442](https://github.com/middag-io/middag-php-ui/commit/f9014420c41b32342b3925d1629b9bd80d253a00))

## [1.6.0](https://github.com/middag-io/middag-php-ui/compare/v1.5.1...v1.6.0) (2026-08-27)


### Features

* **table:** declare the cell renderer of a column ([9146096](https://github.com/middag-io/middag-php-ui/commit/91460967c7562a6b4d0c3e1a610a3dced50f7706))


### Bug Fixes

* **ci:** replace removed PHPUnitSetList::PHPUNIT_120 with composer-based set ([61331db](https://github.com/middag-io/middag-php-ui/commit/61331db6790967a7e4d08a460c0775535aab2bb6))


### Documentation

* canonical AGENTS.md, CLAUDE.md symlink ([33e2cea](https://github.com/middag-io/middag-php-ui/commit/33e2cea67cc1061d517e2263d492dad4a2d442b4))

## [1.5.1](https://github.com/middag-io/middag-php-ui/compare/v1.5.0...v1.5.1) (2026-07-29)


### Miscellaneous

* **build:** cache do phpstan por repo, em vez do diretorio global da maquina ([5979cf6](https://github.com/middag-io/middag-php-ui/commit/5979cf665062ef928108f71f05897b770e370982))
* promove develop para main ([a976506](https://github.com/middag-io/middag-php-ui/commit/a97650655958d2b774444ad6c3bc78f44ff6796f))

## [1.5.0](https://github.com/middag-io/middag-php-ui/compare/v1.4.0...v1.5.0) (2026-07-24)


### Features

* **action:** add panel ActionTarget kind + editablePanel PageBuilder ([b620314](https://github.com/middag-io/middag-php-ui/commit/b620314e93a5711beaac254de221a5bdb57e7ada))
* **action:** editable side-panel — panel ActionTarget + editablePanel PageBuilder ([1fc8919](https://github.com/middag-io/middag-php-ui/commit/1fc8919c51b4017df8c600b7c5a5ee5f04fe7a8f))
* **action:** panel ActionTarget kind + editablePanel PageBuilder ([d71b4b0](https://github.com/middag-io/middag-php-ui/commit/d71b4b0b52a0c90015580b1bfdf6fa8285ca2e64))


### Documentation

* reformat UI-001/UI-002 to MADR-compact, extract REF to docs-middag-dev ([760ac19](https://github.com/middag-io/middag-php-ui/commit/760ac19e6980f9c3d11958fff06931077afc9a51))

## [1.4.0](https://github.com/middag-io/middag-php-ui/compare/v1.3.1...v1.4.0) (2026-07-14)


### ⚠ BREAKING CHANGES

* **block:** ChartSeries is now {key,label,color?} instead of {name,data[]}, and BlockBuilder::chart()/RegionBuilder::chart() signatures changed to (key, type, series, categoryKey, data, options).

### Features

* **block:** rich chart shape and tabs defaultTab ([2d709de](https://github.com/middag-io/middag-php-ui/commit/2d709ded37b7fa10daf69b1a691a1ea2bc07d989))


### Miscellaneous

* pin next release as 1.4.0 ([9e8da15](https://github.com/middag-io/middag-php-ui/commit/9e8da154326ff93498b598cede12137368d97a74))

## [1.3.1](https://github.com/middag-io/middag-php-ui/compare/v1.3.0...v1.3.1) (2026-07-09)


### Miscellaneous

* release 1.3.1 ([59c6eff](https://github.com/middag-io/middag-php-ui/commit/59c6effce282306b2c6f38261dbf1e60e36c7dd6))

## [1.3.0](https://github.com/middag-io/middag-php-ui/compare/v1.2.4...v1.3.0) (2026-07-09)


### ⚠ BREAKING CHANGES

* enum case names changed for FragmentKind, ValueFormat, ActionIntent, ThemeMode, FieldType, ActionTargetKind, NotificationLevel, RegionUpdateMode, ConditionOperator, ChartType, FilterType, RenderTarget, FormComponent and HttpMethod. Consumers referencing cases by name must update (backed values unchanged).

### Features

* rename all enum cases to strict PascalCase (PER-CS 2.0) ([f65f9df](https://github.com/middag-io/middag-php-ui/commit/f65f9dfab655dd58d472d627e0a57b8b16048468))


### Miscellaneous

* release 1.3.0 ([bb7e698](https://github.com/middag-io/middag-php-ui/commit/bb7e698544a2e4b5590a0934374691c40d4d3450))
* release ui 1.3.0 ([94c3141](https://github.com/middag-io/middag-php-ui/commit/94c31418c646fece4136d5307fcbfa4836dfe4b7))

## [1.2.4](https://github.com/middag-io/middag-php-ui/compare/v1.2.3...v1.2.4) (2026-07-08)


### Documentation

* use Module vocabulary in [@api](https://github.com/api) docblocks ([d133e52](https://github.com/middag-io/middag-php-ui/commit/d133e52f548851f41f74c648b0f4d570ce42c468))


### Miscellaneous

* **dist:** export-ignore /bin in the published archive ([b866421](https://github.com/middag-io/middag-php-ui/commit/b866421ffd27f8c0cabc70cb9409dc15c5eb303d))
* release 1.2.4 ([8af260c](https://github.com/middag-io/middag-php-ui/commit/8af260cb48054e3e2f3bf783ea06e4e2c2a3c036))

## [1.2.3](https://github.com/middag-io/middag-php-ui/compare/v1.2.2...v1.2.3) (2026-07-06)


### Miscellaneous

* release ui 1.2.3 ([85d75ee](https://github.com/middag-io/middag-php-ui/commit/85d75ee78e7e2a39a992b386183af3ee0971e58b))

## [1.2.2](https://github.com/middag-io/middag-php-ui/compare/v1.2.1...v1.2.2) (2026-07-05)


### Documentation

* **api:** add API-STABILITY.md and link it from CONTRIBUTING ([229aba1](https://github.com/middag-io/middag-php-ui/commit/229aba156531136abe2da9b1a022c22ab6d85a36))
* **changelog:** correct stale namespace in 0.7.0 breaking note ([29f5564](https://github.com/middag-io/middag-php-ui/commit/29f55644791081508df9984470e3164d450ada8e))


### Miscellaneous

* release 1.2.2 ([8249e73](https://github.com/middag-io/middag-php-ui/commit/8249e73e74941a47f2c4697efb49a5698fe5c4ec))

## [1.2.1](https://github.com/middag-io/middag-php-ui/compare/v1.2.0...v1.2.1) (2026-07-03)


### ⚠ BREAKING CHANGES

* **table:** Middag\Ui\Table\TableOptions is now Middag\Ui\Table\TableDisplayOptions. The JSON wire contract is unchanged.

### Refactoring

* **table:** rename TableOptions to TableDisplayOptions ([ee6d155](https://github.com/middag-io/middag-php-ui/commit/ee6d1554c6b381d388926fba03d8e2436a3eb178))


### Documentation

* **architecture:** align the concern table with the real src layout ([c4ff42c](https://github.com/middag-io/middag-php-ui/commit/c4ff42c2dabd68cca00f3f218ff9e34099e507b3))
* **block:** document the optional mark-read pair on activity-timeline entries ([a457bbe](https://github.com/middag-io/middag-php-ui/commit/a457bbe813e0a28d2b6b12ad77e89b926ac74973))
* **contributing:** point cross-cutting VOs at Shared/ValueObject ([d70cf21](https://github.com/middag-io/middag-php-ui/commit/d70cf21c4d5c405d4bf122f3624cff5bd9165a7d))
* **contributing:** record the audit-consolidation patch exception ([5158a2d](https://github.com/middag-io/middag-php-ui/commit/5158a2dd821c9eb8675e4fcc5ca966cd0db2cd42))
* **readme:** use TableDisplayOptions in the table builder sample ([5f589fb](https://github.com/middag-io/middag-php-ui/commit/5f589fb89872b25c817cf78afa9c08a8da1f6979))
* **versioning:** replace pre-1.0 claims with the 1.x line policy ([90fd74c](https://github.com/middag-io/middag-php-ui/commit/90fd74cbf6a271bb4f0d7574dd02aab6d17b65e2))


### Miscellaneous

* **composer:** align scripts with the canonical MIDDAG baseline ([416d7a1](https://github.com/middag-io/middag-php-ui/commit/416d7a1eccdf8314b73dc60a83484c4231e3b6f2))
* release 1.2.1 ([ef04162](https://github.com/middag-io/middag-php-ui/commit/ef0416275ee6582acc8eb575c27e45e637d7667c))

## [1.2.0](https://github.com/middag-io/middag-php-ui/compare/v1.1.1...v1.2.0) (2026-07-02)


### ⚠ BREAKING CHANGES

* **shared:** namespaces Middag\Ui\Shared\Data, Middag\Ui\Shared\Schema and Middag\Ui\Shared\ProvidesJsonSchema moved; update imports to Middag\Ui\Shared\ValueObject, Middag\Ui\Schema and Middag\Ui\Shared\Concerns\ProvidesJsonSchema.

### Refactoring

* **shared:** align Shared with closed type-bag vocabulary ([76cb7da](https://github.com/middag-io/middag-php-ui/commit/76cb7dac803d89a9f7d7f92734343e93597a86cd))

## [1.1.1](https://github.com/middag-io/middag-php-ui/compare/v1.1.0...v1.1.1) (2026-06-30)


### Miscellaneous

* release 1.1.1 ([05d3155](https://github.com/middag-io/middag-php-ui/commit/05d315590d7e752ede3db9c7b72b276767eef09b))

## [1.1.0](https://github.com/middag-io/middag-php-ui/compare/v1.0.0...v1.1.0) (2026-06-06)


### Features

* **contracts:** emit canonical form-field schema (FormSchemaNode island) ([aa44237](https://github.com/middag-io/middag-php-ui/commit/aa442373f6f080d24eade6f22b9524b92f8dbfc7))
* **form:** add FileValue wire VO for file-upload field values ([5bef40b](https://github.com/middag-io/middag-php-ui/commit/5bef40b9b0c4c00288f961cbcf6aae9179b37a2d))
* **form:** first-class FormErrors/FieldError defs with the form-level (_) key ([73df262](https://github.com/middag-io/middag-php-ui/commit/73df2626ede89b1911eed0faa0389e02d7572896))
* **form:** formPanel dual-accepts FormSchemaNode VOs ([776f97b](https://github.com/middag-io/middag-php-ui/commit/776f97b057df0f111d17223f5c20a7f080657c31))
* **page:** add optional entities map to the page contract envelope ([c9ca386](https://github.com/middag-io/middag-php-ui/commit/c9ca3866f2955db058e21b99a6280b549bf3190d))

## [1.0.0](https://github.com/middag-io/middag-php-ui/compare/v0.9.0...v1.0.0) (2026-06-04)


### Miscellaneous

* **release:** stabilize the public API at 1.0.0 ([b5ffa91](https://github.com/middag-io/middag-php-ui/commit/b5ffa9128d48171209f079605608e50e7d54897a))

## [0.9.0](https://github.com/middag-io/middag-php-ui/compare/v0.8.2...v0.9.0) (2026-06-04)


### ⚠ BREAKING CHANGES

* **ui:** removed Middag\Ui\Condition\Contract\ConditionInterface (unused @api). Build Condition value objects directly; no consumer referenced the interface.

### Bug Fixes

* **ui:** expose Section and Group layout primitives as public [@api](https://github.com/api) ([fff88ce](https://github.com/middag-io/middag-php-ui/commit/fff88ce8304242c79fbe7a1693a4968b0bc791be))


### Refactoring

* **ui:** drop the unused ConditionInterface contract ([7aced16](https://github.com/middag-io/middag-php-ui/commit/7aced16d21d7d489beaae97fccf51d92d88150e8))


### Documentation

* **ui:** add the docs/ technical reference ([efa7bef](https://github.com/middag-io/middag-php-ui/commit/efa7bef399665af04ab0dced790870af7f669ddd))
* **ui:** rewrite CLAUDE.md in English and expand the contributor guide ([69d8be4](https://github.com/middag-io/middag-php-ui/commit/69d8be4237eca276de8b35e6e157f4827fdba45a))
* **ui:** switch README to Packagist install and de-rot the header ([3068221](https://github.com/middag-io/middag-php-ui/commit/3068221c99f3065a40b9d03adb1a8af60631b6d5))
* **ui:** tidy public docblocks for the reviewed release ([03440db](https://github.com/middag-io/middag-php-ui/commit/03440db3a9892cbb79edfbe33d49de1a2e9254f6))


### Miscellaneous

* **hooks:** accept the breaking-change marker in commit-msg ([95f1537](https://github.com/middag-io/middag-php-ui/commit/95f1537e903d36b93b8fd8798cfb8d59870950fa))
* **ui:** add community-health files and templates ([6f3f05d](https://github.com/middag-io/middag-php-ui/commit/6f3f05d2d9cd4228316d0c9f2cbda0caaf932a85))

## [0.8.2](https://github.com/middag-io/middag-php-ui/compare/v0.8.1...v0.8.2) (2026-06-03)


### Features

* **block:** denseTable() accepts block meta param ([308f1e6](https://github.com/middag-io/middag-php-ui/commit/308f1e603bcf16a1a13a237b290e284bc70e611d))

## [0.8.1](https://github.com/middag-io/middag-php-ui/compare/v0.8.0...v0.8.1) (2026-06-02)


### Bug Fixes

* **chart:** restrict FREE ChartType to line/bar/area ([d2f478e](https://github.com/middag-io/middag-php-ui/commit/d2f478e7f319ddfa99ca0dccedfa5a7bce715517))

## [0.8.0](https://github.com/middag-io/middag-php-ui/compare/v0.7.0...v0.8.0) (2026-06-02)


### ⚠ BREAKING CHANGES

* **ui:** UI interface FQNs moved from Middag\Ui\<Concern>\<Name>Interface to Middag\Ui\<Concern>\Contract\<Name>Interface; consumers must update imports. Middag\Ui\Workflow\WorkflowNodeDescriptorInterface is removed.

### Features

* **ui:** move concern interfaces into Contract/ subnamespace ([59e5361](https://github.com/middag-io/middag-php-ui/commit/59e5361013340de4f018b19480c86f66c84bef0a))

## [0.7.0](https://github.com/middag-io/middag-php-ui/compare/v0.6.4...v0.7.0) (2026-06-02)


### ⚠ BREAKING CHANGES

* **ui:** Middag\Ui\Block\BlockInterface and Middag\Ui\Dashboard\DashboardWidgetInterface are removed; implementers use Middag\Core\Ui\Admin\Contract\* instead.

### Bug Fixes

* **form_panel:** lowercase the HTTP method (FormMethod is lowercase) ([977b167](https://github.com/middag-io/middag-php-ui/commit/977b16765d12ada3883dec06ace21a855b6a0e35))
* **ui:** correct stale formPanel method assertion to lowercase wire value ([a1777b3](https://github.com/middag-io/middag-php-ui/commit/a1777b3ca038b2e479dcc713de82702d98a43cc4))


### Refactoring

* **ui:** apply ui-review quality fixes ([2782702](https://github.com/middag-io/middag-php-ui/commit/2782702db6e84d7a11a83286a2e2074e7bd1c14c))
* **ui:** drop BlockInterface and duplicate DashboardWidgetInterface ([1d0486e](https://github.com/middag-io/middag-php-ui/commit/1d0486e18e32dfbf061309a5fb5e409ae0af603b))


### Documentation

* **ui:** align CLAUDE.md on concern-first terminology ([4c52ef9](https://github.com/middag-io/middag-php-ui/commit/4c52ef9d033e7155dac8eef530f5884815403e1d))
* **ui:** realign CLAUDE.md to feature-first and the render-lives-in-core rule ([81892ba](https://github.com/middag-io/middag-php-ui/commit/81892baff0e76a9dee681328cf42ab342899bc26))

## [0.6.4](https://github.com/middag-io/middag-php-ui/compare/v0.6.3...v0.6.4) (2026-06-02)


### Bug Fixes

* **form_panel:** emit required errors + meta in the block payload ([122faa0](https://github.com/middag-io/middag-php-ui/commit/122faa0dc0ed15dacd0636653af1ee404ec62adc))


### Miscellaneous

* strip stale ADR refs + tag schema-emitter internals + .specify export-ignore ([7478d1f](https://github.com/middag-io/middag-php-ui/commit/7478d1ff1b1ffa894fb2cbeef87847cc4108c1d8))

## [0.6.3](https://github.com/middag-io/middag-php-ui/compare/v0.6.2...v0.6.3) (2026-06-01)


### Features

* **field-type:** add slider, otp, native_select field types ([d7ef372](https://github.com/middag-io/middag-php-ui/commit/d7ef37224d4f73a89124b98f3d107f8f98cbacc2))

## [0.6.2](https://github.com/middag-io/middag-php-ui/compare/v0.6.1...v0.6.2) (2026-06-01)


### Features

* **block:** remember flag on BlockDescriptor for Inertia v3 useRemember ([943f630](https://github.com/middag-io/middag-php-ui/commit/943f63096cc8cccabeee6780bbb78e8677cb795b))

## [0.6.1](https://github.com/middag-io/middag-php-ui/compare/v0.6.0...v0.6.1) (2026-06-01)


### Features

* **block:** deferred flag on BlockDescriptor for Inertia v3 deferred props ([2c0ed72](https://github.com/middag-io/middag-php-ui/commit/2c0ed72f7a7d3c49ef91a67b3d8af703e5c262bf))


### Documentation

* refresh README for v0.6.0 + OSS framing ([274a01b](https://github.com/middag-io/middag-php-ui/commit/274a01bbd5f370037c840c1be5d313415376620a))

## [0.6.0](https://github.com/middag-io/middag-php-ui/compare/v0.5.0...v0.6.0) (2026-05-29)


### ⚠ BREAKING CHANGES

* every Middag\Ui\* FQN changes (stereotype-first layout replaced by concern-first). Pre-1.0, no compatibility shims. Consumers must update imports to the new namespaces.

### Features

* emit JSON Schema from value objects ([4948765](https://github.com/middag-io/middag-php-ui/commit/4948765b24f05a3c6f6e3f03ffdf1b48acbf86a4))


### Refactoring

* reorganize ui to concern-first ([51d35dd](https://github.com/middag-io/middag-php-ui/commit/51d35dd6e98481d8251ec27f5be8816769e2c9a8))
* reorganize ui to concern-first (BREAKING → 0.6.0) ([87b01cc](https://github.com/middag-io/middag-php-ui/commit/87b01cc549900225c8eda8830b76b2943050a77d))

## [0.5.0](https://github.com/middag-io/middag-php-ui/compare/v0.4.0...v0.5.0) (2026-05-29)


### ⚠ BREAKING CHANGES

* **ui:** BlockBuilder::activityTimeline() / markdownPanel() parameters and their wire keys (hasMore, loadMoreHref, maxHeight) are renamed; PageBuilder::help() parameter learn_more -> learnMore. Downstream reconciled in cascade.

### Features

* **ui:** add partial fragment contracts for client-owned pages (Fase 3) ([eb86e94](https://github.com/middag-io/middag-php-ui/commit/eb86e94b6a3bb2e1047a30b4a2ee13f83125b445))
* **ui:** close contract gaps for class-admin parity (i18n, prefs, tables, actions) ([a6b9288](https://github.com/middag-io/middag-php-ui/commit/a6b92889cffc282ebd445a55586479ebf3464c2b))
* **ui:** CrudBuilder filter controls and searchable index ([39e4ac1](https://github.com/middag-io/middag-php-ui/commit/39e4ac1b932f4277d3cc1f5ee5f87271e529e37f))
* **ui:** typed Tab and ChartSeries block VOs ([d996d0b](https://github.com/middag-io/middag-php-ui/commit/d996d0b4f432373ff3ccdb753cd2480aa68b4fdf))
* **ui:** wire CrudBuilder capability; remove dead form() ([8bd16b7](https://github.com/middag-io/middag-php-ui/commit/8bd16b7a6d27a250c479c019226d2da8611ad94a))


### Bug Fixes

* **ci:** php-cs-fixer config parse error on PHP 8.2/8.3 ([db9ab3b](https://github.com/middag-io/middag-php-ui/commit/db9ab3b52aa542b1c8258f9fca5cede79ad9702e))
* **ui:** honest CrudBuilder naming + i18n titles; FormStep fields string-only ([f98ccb3](https://github.com/middag-io/middag-php-ui/commit/f98ccb35f195ec6379792f6bf34d659c1f4aeab9))


### Refactoring

* **form:** move layout VOs out of Infrastructure into Data/Form/Layout ([4af118e](https://github.com/middag-io/middag-php-ui/commit/4af118eaf3e43a235cd32f7d228c8b0c7811e306))
* **page:** make AbstractPage::build() a default-throw instead of abstract ([9640a47](https://github.com/middag-io/middag-php-ui/commit/9640a47da56842613eb7c4cf6e776f2df9adda13))
* **ui:** apply omit-empty to NavigationNode and TableConfig ([c38ce6e](https://github.com/middag-io/middag-php-ui/commit/c38ce6e55cd3301734047c88a36173133b1800e0))
* **ui:** camelCase internal props and named-args ([409a4b4](https://github.com/middag-io/middag-php-ui/commit/409a4b4ffd657764523287d509a16bd3c9801ab7))
* **ui:** camelCase the last snake_case wire keys and params ([3df91af](https://github.com/middag-io/middag-php-ui/commit/3df91af568e2c699c9bb709fb5eb21f9f88d3629))
* **ui:** consolidate layer structure and decouple host resolver ([92df7b8](https://github.com/middag-io/middag-php-ui/commit/92df7b80fd81fe1d12bacda7718550fc0b8c5219))
* **ui:** flatten Contract and Data into single per-role dirs ([4f68705](https://github.com/middag-io/middag-php-ui/commit/4f68705c3dc16df16de49764e55ebe8cf635d545))
* **ui:** make Group, Section, FormState immutable readonly VOs ([d18c6c9](https://github.com/middag-io/middag-php-ui/commit/d18c6c99c88e5ef8e06069f61acd29401f7dba21))
* **ui:** RegionBuilder delegates to BlockBuilder factories ([ca88ed2](https://github.com/middag-io/middag-php-ui/commit/ca88ed23b4ae6f14643adc1e857d9e11aace8800))
* **ui:** remove host-specific leaks and add CI ([c91f39d](https://github.com/middag-io/middag-php-ui/commit/c91f39de281e27c103a3ded70c1c0f007e85ca65))
* **ui:** remove redundant CrudControllerSupport and dissolve Support/ layer ([83f3582](https://github.com/middag-io/middag-php-ui/commit/83f3582896bc142ab485847ba664abda6362e883))
* **ui:** Section.label aligns with the canonical label shape ([bbc32af](https://github.com/middag-io/middag-php-ui/commit/bbc32af19596b6b191cf43e01344a9f6307dee58))
* **ui:** tighten public surface and enforce conventions ([d349304](https://github.com/middag-io/middag-php-ui/commit/d349304bdec3d5381f9db5ff5dda0aa2be7364bb))
* **ui:** unify actions into one canonical Action VO with discriminated target ([384e1e3](https://github.com/middag-io/middag-php-ui/commit/384e1e36061ae092f48fc05e2ddd02a923f7a684))


### Documentation

* **api:** reclassify public surface [@internal](https://github.com/internal) -&gt; [@api](https://github.com/api) ([d3e6c14](https://github.com/middag-io/middag-php-ui/commit/d3e6c140f8c357b3ab01df4803f8e548e6c55bd1))
* **ui:** add Features overview table; fix Section.label example ([1669eee](https://github.com/middag-io/middag-php-ui/commit/1669eeef60fe41b3c40229bae8294e07afc90837))
* **ui:** fix stale README examples, strip host/framework names from docblocks, pin boundary invariant ([198f85a](https://github.com/middag-io/middag-php-ui/commit/198f85a6896956f622473b20c186b681ccf110bc))

## [0.4.0](https://github.com/middag-io/middag-php-ui/compare/v0.3.0...v0.4.0) (2026-05-26)


### Features

* **page:** port PageContract impl from local_middag ([#5](https://github.com/middag-io/middag-php-ui/issues/5)) ([66bca6b](https://github.com/middag-io/middag-php-ui/commit/66bca6b1c3ccb601c9fb790934a8d224ba6382cf))

## [0.3.0](https://github.com/middag-io/middag-php-ui/compare/v0.2.0...v0.3.0) (2026-05-24)


### Miscellaneous Chores

* release 0.3.0 ([68f10d9](https://github.com/middag-io/middag-php-ui/commit/68f10d9750c56626f978e85aad46d290413e50c9))

## [0.2.0](https://github.com/middag-io/middag-php-ui/compare/v0.1.0...v0.2.0) (2026-05-23)


### Features

* **contract:** host Form contracts + Shared/Form data + Form enums (B-002, PD-039 A) ([6317195](https://github.com/middag-io/middag-php-ui/commit/63171950719f9b9aee63da5823573d2ef3e1e0ac))
* **contracts:** add PageInterface marker (B-009) ([c3c2c6b](https://github.com/middag-io/middag-php-ui/commit/c3c2c6bff029155d6d36dcd9646de759ad9da208))
* **contracts:** port 5 UI contracts from framework (B-001/B-003) ([7d3320e](https://github.com/middag-io/middag-php-ui/commit/7d3320e081b0c9147c7f81d42cf189d360c09e3e))
* **infrastructure:** host Inertia form renderer + Layout primitives (B-017) ([30f5de6](https://github.com/middag-io/middag-php-ui/commit/30f5de69140ee6a441911ca29f62bea8056acc4a))
* **page:** add AbstractPage base class (B-039) ([c7b56fd](https://github.com/middag-io/middag-php-ui/commit/c7b56fd767e56b1ac55f911c63023a0665ef4e58))
* **ui:** add Support/ utilities (CrudConventionResolver, CrudControllerSupport) ([ee1eee1](https://github.com/middag-io/middag-php-ui/commit/ee1eee1c032b59c45b3b79eea36326ba2bcc4b36))
* **ui:** port Widget triple + Table DTOs from framework/moodle (B-040/B-041) ([0d1143a](https://github.com/middag-io/middag-php-ui/commit/0d1143a81babb68b28164ea8631e4c8e83c4e41c))
