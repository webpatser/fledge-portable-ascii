# Changelog

## [2.0.1] - 2026-12-27

### Security
- `remove_invisible_characters()` ported from stock voku/portable-ascii 2.1.2: nested URL-encoded escapes (`%0%0..00` with `$url_encoded = true`) now take linear time instead of quadratic, and `$replacement = '%00'` no longer loops forever
- `to_ascii()` and `charsArrayWithOneLanguage()` no longer cache data per unknown language name: all languages without a map share one entry, so memory in long-running workers stays bounded when the name comes from a request. The output is unchanged

### Fixed
- `remove_invisible_characters()` with `$keep_basic_control_characters = false` keeps invalid UTF-8 and cleans the valid parts around it (it returned an empty string)
- `remove_invisible_characters()` with `$url_encoded = true` and `$keep_basic_control_characters = false` turns `%0C` (form feed) into a space instead of removing it
- `remove_invisible_characters()` returns the input unchanged when PCRE fails (it returned an empty string); `preg_last_error()` reports the failure
- `getAllLanguages()` no longer lists private constants (`language_only_keys`)

### Differences from voku/portable-ascii
- Output now matches stock voku/portable-ascii 2.1.2, with the same two data exceptions as in 2.0.0 (Hindi nukta letters and the `uk` digraph `зг`)

## [2.0.0] - 2026-11-22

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
