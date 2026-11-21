# Changelog

## [2.0.0] - 2026-11-21

### Changed
- **Breaking:** PHP 8.6 is now required (`"php": "^8.6"`); PHP 8.5 is no longer supported
- Language pass over `src/`: reviewed for `clamp()` and first-class callable opportunities; no site qualified without changing behaviour, so the code is unchanged. The public API is unchanged
- The package now replaces `voku/portable-ascii` 2.1.99 (was 2.0.99), matching the stock version whose output it follows
- README states the latest-PHP-only support policy

### Added
- GitHub Actions workflow running the Pest suite on PHP 8.6
- Pest 5 (PHPUnit 13) replaces Pest 3 and 4 as the dev dependency, since Pest 4 cannot install on PHP 8.6

### Fixed
- `to_ascii()` output no longer depends on how many distinct non-ASCII characters the input has: short inputs now apply every multi-character key of the merged map, as long inputs already did
- Greek digraphs (for example `Αυ` to `Au`, `ΑΥ` to `AU`) now apply in short inputs
- The Ukrainian `зг` to `zgh` digraph applies only for `uk`; other languages give `zg` again (`Str::slug('Разговор')` is `razgovor`)
- The short-input path hands `strtr()` only the pairs the input can match, and the `$replace_single_chars_only` map is cached per language

### Differences from voku/portable-ascii
- Output matches stock voku/portable-ascii 2.1.1, except for two deliberate data fixes: Hindi nukta letters `ड़`/`ढ़` give `da`/`dha` (stock `ugDha`/`ugDhha`), and `uk` applies `зг` to `zgh` (stock `zh`)

## [1.0.0] - 2026-04-09

### Added
- Initial release based on webpatser/portable-ascii 3.1.0
- PHP 8.5 minimum, ext-mbstring required
- Removed all runtime capability detection: mbstring always used
- `mb_str_split()` replacing `preg_match_all` for character splitting
- `mb_convert_encoding()` replacing regex for UTF-8 cleaning
- Fixed Bulgarian, Ukrainian, Austrian (Eszett), and Hindi transliteration
- 247 tests, 1602 assertions
