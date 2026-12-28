# webpatser/fledge-portable-ascii

PHP 8.6 optimized drop-in replacement for [`voku/portable-ascii`](https://github.com/voku/portable-ascii), built for [Fledge](https://github.com/webpatser/fledge-framework).

## Why a separate package?

The base [`webpatser/portable-ascii`](https://github.com/webpatser/portable-ascii) supports PHP 8.1+ and conditionally detects extensions at runtime. This variant requires PHP 8.6 and ext-mbstring, removing all conditionals for maximum performance:

- No runtime capability detection: mbstring is always available
- `mb_str_split()` directly (no `preg_match_all` fallback)
- `mb_convert_encoding()` for UTF-8 cleaning (no regex fallback)
- All PHP 8.6 features enabled unconditionally

## Installation

```bash
composer require webpatser/fledge-portable-ascii
```

Replaces both `voku/portable-ascii` and `webpatser/portable-ascii` via Composer's `replace` directive.

## Requirements

- PHP 8.6+
- ext-mbstring (required, not optional)
- ext-intl (optional, used in strict transliteration mode)

## PHP version policy

This package supports only the latest stable PHP release. When a new PHP version is released, the next release of this package requires it and support for the previous PHP version ends. Currently: PHP 8.6.

## Versioning

Versions follow upstream `voku/portable-ascii`: 2.1.2 matches upstream 2.1.2, and Fledge-only changes on top of it get a fourth digit (2.1.2.1).

## Usage

Same API as `voku/portable-ascii`:

```php
use voku\helper\ASCII;

ASCII::to_ascii('Düsseldorf', 'de');    // 'Duesseldorf'
ASCII::to_slugify('Hello Wörld!');      // 'hello-world'
ASCII::to_transliterate('こんにちは');   // 'konnichiha'
ASCII::is_ascii('hello');               // true
```

## Credits

Based on [webpatser/portable-ascii](https://github.com/webpatser/portable-ascii), which is a modernized fork of [voku/portable-ascii](https://github.com/voku/portable-ascii) by [Lars Moelleken](https://github.com/voku).

## License

MIT
