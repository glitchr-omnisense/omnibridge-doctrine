# Changelog

All notable changes are documented here, per release tag (`v1.0.0`, `v1.1.0`... on the `1.x` branch). The
releases are made by `.github/workflows/release.yml` from this file: the coming changes stay under
`## [Unreleased]` until a version takes them.

## [Unreleased]

## [2.0.1] - 2026-11-30

### Fixed
- `MetadataSnapshot` under doctrine/dbal 4.6, whose `TypeRegistry` has no `getMap()` any more: the types are read by name
  (`Type::getTypesMap()`), on any DBAL 4.

## [2.0.0] - 2026-11-14

For omnisense/omnibase 6.0, which removes the former names of the classes it moved here (the core 6.0 conflicts with
this package < 2.0). Runs omnisense/omnibase 5.1 as well. The core's UPGRADE-6.0.md lists the former names.

### Changed (breaking)
- `Omnibase\Database\Mapping\ClassMetadataManipulator` gives a field's `form_type` by the new names
  (`Omnibridge\Symfony\Omnibase\Field\Type\SelectType`... where 1.x gave `'Base\Field\Type\SelectType'`); the
  subscribers name `Omnibridge\Symfony\Omnibase\BaseBundle`.
- `Omnibase\DatabaseSubscriber\DemoAccountLockSubscriber` takes `?Omnibridge\Contract\Requests` only: Symfony's
  `RequestStack` (deprecated) is no longer adapted - the core 6.0 has no `RequestsOf` any more.

### Changed
- `Omnibase\MetadataSnapshot` records a repository class by its former name, as it does a filter and a type: the
  core's entities name their repositories by their new names since 6.0, and a snapshot recorded on 5.x compares equal.
- composer.json: branch alias `dev-2.x` → `2.x-dev`. Every former name in src/, tests/ and docs/ written with its new name.

## [1.0.1] - 2026-11-13

### Changed

- `composer.json` requires `omnisense/omnibridge: ^1.0.1` instead of `1.x-dev`: 1.0.0 did not install in a project
  of the default (stable) minimum-stability. 1.0.1 is the first omnisense/omnibridge with `ForeignKey::action()`,
  which `MetadataDescription` calls (below).
- `MetadataDescription`: a foreign key's ON DELETE and ON UPDATE are read from DBAL's referential actions
  (`getOnDeleteAction()`, `getOnUpdateAction()`, DBAL 4.3 and later) instead of `onDelete()` and `onUpdate()`,
  deprecated since DBAL 4.5, and written by omnisense/omnibridge's `ForeignKey::action()` (upper case, null for
  RESTRICT and NO ACTION), the normalisation of the description built without Doctrine. DBAL 4.2 is still read through
  `onDelete()` and `onUpdate()`. `ReferentialActionsTest`: each ON DELETE an entity may declare (none, RESTRICT and NO
  ACTION in either case, CASCADE, SET NULL) gives the description built without Doctrine, and no deprecation of either
  method is triggered.

## [1.0.0] - 2026-11-10

What 1.0 holds, gathered for its first release candidate.

### Added

- `NamingStrategy`: Doctrine's naming strategy on omnisense/omnibridge's naming (`App\Entity\Thread\Tag` is
  `threadTag`, `Thread::$tags` the join table `thread_tags (thread_id, threadTag_id)`), checked against every table
  of an omnibase site; omnibase's own naming strategy extends it.
- `Types::register()`: `datetime` and `datetimetz` written and read in UTC, `utc_datetime` and
  `utc_datetime_immutable`; an unreadable date refused as DBAL 4 refuses it (`InvalidFormat`).
- `EntityManagers::create()`: an entity manager with those types, attribute mapping and PHP's native lazy
  objects, the metadata kept in memory without a cache, and a `configure:` closure that receives the configuration
  before the entity manager exists.
- `DeclarationDriver`: a mapping driver that builds a class's metadata from its declaration
  (`Omnibridge\Schema\Declaration`), the same metadata Doctrine's attribute driver builds.
- `MetadataDescription::of()`: what an entity manager maps, in omnisense/omnibridge's neutral `Description`.
- `Omnibridge\Doctrine\Omnibase\`: omnisense/omnibase's persistence on Doctrine, moved from the core by its plan
  "omnibase agnostic" (steps F3 to S): the adapters of omnibridge's persistence contracts (`DoctrineUnitOfWork`,
  `DoctrineBackend`, `DoctrineRepositories`, `DoctrineShapes`, `QueryPages`), the behaviours' Doctrine backends,
  the mapping, types, walkers, filters and middleware, the finder language's compiler and the core's repositories,
  the Doctrine listeners, and the console's Doctrine tasks. Analysed by omnisense/omnibase's PHPStan, which
  installs the core.

### Fixed

- `StartingWith`, `EndingWith` and their `Not` read their value literally (`LIKE ? ESCAPE '!'`).
- `MetadataSnapshot` leaves out a completor's null values on 5.x only.
