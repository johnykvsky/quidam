# Changelog

All notable changes to this project are documented here. The project follows [Semantic Versioning](https://semver.org).

Seeded output (values produced for a given seed and clock) is stable across **patch** releases. Minor and major releases may change it - every change is listed under **Seeded output changes**. See [Seed stability](docs/quidam.md#seed-stability).

## [0.0.3] - 2026-12-28

### Added

- `Internet::safeUrl()` - URL in a reserved `example.*` domain, safe to request. New method of `InternetExtensionInterface` - classes implementing the interface from scratch need it, subclasses of `Core\Internet` have it
- `Testing\UsesQuidamTrait` - PHPUnit trait: a generator per test, a failed test prints the seed which repeats it (`QUIDAM_SEED`)
- Filler: lists with a docblock type (`list<ItemDto>`, `ItemDto[]`...) get 1-3 elements instead of staying empty
- Filler: `int $id` counts objects of the class (1, 2, 3...) instead of a random 1-1000, which repeated

### Fixed

- `randomElements(unique: true)` compares strictly, like `unique()` - `'1'` and `'01'`, or `'0e123'` and `'0e456'` were the same value
- `snowflake()` without date is monotonic - ids of the same millisecond (or a frozen clock) could repeat and weren't ordered
- command line: values which can't be JSON (binary strings) print an error instead of an uncaught exception
- command line: an integer option out of range (`--seed 99999999999999999999`) is an error, it was silently changed to `PHP_INT_MAX`
- command line: big outputs (`-n 1000000`) don't run out of memory

### Changed

- CI also runs on PHP 8.6
- docs: seeders and fixtures make unique emails from the record's id - `unique()` in forks can depend on other records; factories use the email of the same person; one set of performance numbers; `url()` and `domainName()` warn that the domain may be real

### Seeded output changes

An exception to the patch release rule - the old values were the bug:

- `Uuid::snowflake()` without date - the second and later ids of the same millisecond (the first one is the same), and random values drawn after them
- `randomElements(unique: true)` - only for lists with loosely equal values, i.e. `1` and `'1'`
- Filler - objects with `int $id` or a list with a docblock type, and random values drawn after those fields

## [0.0.2] - 2026-10-13

Dead languages: eleven language packs for fun, from the Akkadian of Babylon to Shakespeare's English - and Klingon - in `src/DeadLanguagePack`, with `ancient()` to pick one at random. See [Dead languages](docs/dead-languages.md).

### Added

- dead language packs in `Quidam\DeadLanguagePack`, each with its own README, tests and seed snapshot:
  - `akk_IQ` Akkadian - names with the father's name, cuneiform (`cuneiform()`), the Babylonian lunar calendar, silver in minas and shekels
  - `grc_GR` Ancient Greek - names with father and deme, the Attic calendar dated by Olympiads, Greek numerals
  - `la_VA` Latin - praenomen, nomen and cognomen, the Roman calendar, Roman numerals
  - `got_IT` Gothic - Wulfila's alphabet (`gothic()`) and numerals, father's names in Gothic genitive
  - `ang_GB` Old English - two-element names, the seven kingdoms, Bede's month names
  - `non_IS` Old Norse - patronymics and bynames, Younger Futhark runes (`runes()`), the Old Icelandic calendar
  - `fro_FR` Old French - house signs, years of grace, livres, sous and deniers tournois
  - `gmh_DE` Middle High German - named houses, Old German months, charter dates in words
  - `enm_GB` Middle English - inn signs, feast days and regnal years, pounds, shillings and pence
  - `en_XS` Shakespearean English - his characters, Old Style dates, pounds, shillings and pence, insults (`insult()`)
  - `tlh_QO` Klingon - an unofficial fan pack: warriors named by their fathers, Klingon numbers, darseks, stardates
- `Quidam::ancient()` - a generator speaking a random historical language (any dead language pack but Klingon), picked with the generator's randomizer, so the same seed picks the same language: `Quidam::create()->ancient()->person()->name()`. The packs it picks from are in `DeadLanguagePack\AncientLanguages::PACKS`; Klingon and any given pack load with `withProvider()`
- Transliterator: `Ǣ`, `ǣ`, `Ǽ`, `ǽ` (ae), `Ƿ`, `ƿ` (wynn - w), `Ƕ`, `ƕ` (hwair - hw) - Old English and Gothic letters in emails and slugs, dropped before
- docs: [Dead languages](docs/dead-languages.md) - all the packs, what they have in common, writing your own

### Changed

- command line: `-l` finds packs in `Quidam\LanguagePack` and `Quidam\DeadLanguagePack` (`-l pl_PL`, `-l la_VA`); errors and help list the codes of both

### Seeded output changes

- none - existing data has none of the newly transliterated letters

## [0.0.1] - 2026-10-11

Initial release - DummyGenerator's architecture (DI container, interfaces for everything, strategies, provider packs) without magic: no `__call()`, no `parse()` in the core.

### Added

- 24 extensions under interfaces, fetched with typed accessors (`$generator->person()->name()`) or `ext()`
- immutable generator: seeds, frozen clock, `fork()` for stable records, `secure()` randomness, `many()`, `sequence()`
- strategies: `unique()`, `valid()`, `optional()`, strategy chains and generator-wide strategies
- neutral, country-less defaults; country conventions in one `LocaleInterface`
- opt-in add-ons: Template, Filler, Text, RichText, EdgeCases
- Polish language pack `pl_PL` (`src/LanguagePack/pl_PL`) - an example of how to write language packs
- command line `bin/quidam` - expressions, templates, JSON / CSV, language packs (`-l`), config file (`-c`)
- built-in container with no dependencies besides `psr/clock` and `psr/container`; other containers via adapters
- `Testing\SeedSnapshot` to guard seeded output of packs and extensions

[0.0.3]: https://github.com/johnykvsky/quidam/releases/tag/v0.0.3
[0.0.2]: https://github.com/johnykvsky/quidam/releases/tag/v0.0.2
[0.0.1]: https://github.com/johnykvsky/quidam/releases/tag/v0.0.1
