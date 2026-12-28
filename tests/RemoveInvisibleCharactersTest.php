<?php

declare(strict_types=1);

use voku\helper\ASCII;

// Ported from stock voku/portable-ascii 2.1.2: nested url-encoded escapes in linear time, "%0C" (form feed) as
// whitespace, and invalid UTF-8 or a PCRE failure do not erase the string.

/**
 * Ten times as much input takes about ten times as long for a linear pass and a hundred times for a quadratic one.
 */
function expectLinearTime(string $large, string $small, bool $keepBasicControlCharacters): void
{
    // the fastest of three runs, so that a pause of the machine does not count
    $time = static function (string $str) use ($keepBasicControlCharacters): float {
        $fastest = \INF;
        for ($run = 0; $run < 3; ++$run) {
            $start = \microtime(true);
            (void) ASCII::remove_invisible_characters($str, true, '', $keepBasicControlCharacters);
            $fastest = \min($fastest, \microtime(true) - $start);
        }

        return $fastest;
    };

    expect($time($large) / $time($small))->toBeLessThan(30.0);
}

test('remove_invisible_characters removes nested url-encoded control characters', function (string $input, string $replacement, string $expected) {
    expect(ASCII::remove_invisible_characters($input, true, $replacement))->toBe($expected);
})->with([
    'nested' => ['%0%0%0000x', '', 'x'],
    'nested with a rest' => ['%0%0%000x', '', '%0x'],
    'percent before an escape' => ['%%000', '', '%0'],
    'raw control character inside an escape' => ["%0\x010x", '', 'x'],
    'nested with a replacement' => ['%0%0%0000x', '?', '%0%0?00x'],
    'replacement that is an escape' => ['a%01b', '%00', 'a%00b'],
    'replacement that completes an escape' => ['%0%00', '0', '0'],
    'replacement that completes an escape, with text' => ['a%0%00b', '0', 'a0b'],
    'replacement that completes nested escapes' => ['%0%0%0000x', '0', '000x'],
    'replacement cut by a removal' => ['%0%00', '11%1', '1111%1%1'],
]);

test('remove_invisible_characters needs linear time for nested escapes', function () {
    $levels = 20000;
    $input = static fn (int $levels): string => \str_repeat('%0', $levels) . \str_repeat('0', $levels) . 'x';
    $str = $input($levels);

    // toBeTrue() instead of toBe(): no diff of 60 KB strings on failure
    expect(ASCII::remove_invisible_characters($str, true) === 'x')->toBeTrue();
    expect(ASCII::remove_invisible_characters($str, true, '', false) === 'x')->toBeTrue();
    expect(
        ASCII::remove_invisible_characters($str, true, '?')
        === \str_repeat('%0', $levels - 1) . '?' . \str_repeat('0', $levels - 1) . 'x'
    )->toBeTrue();
    expect(ASCII::remove_invisible_characters($str, true, '0') === \str_repeat('0', $levels) . 'x')->toBeTrue();

    expectLinearTime($str, $input(\intdiv($levels, 10)), true);
});

test('remove_invisible_characters needs linear time for escapes and characters that form each other', function () {
    // "\xE2%00\x80\xAE" => U+202E (RIGHT-TO-LEFT OVERRIDE) => "" => "%00" one level up => ...
    $levels = 5000;
    $input = static fn (int $levels): string => 'a' . \str_repeat("\xE2%0", $levels) . \str_repeat("0\x80\xAE", $levels) . 'b';
    $str = $input($levels);

    expect(ASCII::remove_invisible_characters($str, true, '', false) === 'ab')->toBeTrue();
    expectLinearTime($str, $input(\intdiv($levels, 10)), false);

    expect(ASCII::remove_invisible_characters("a\xE2%0\xE2%00\x80\xAE0\x80\xAEb", true, '', false))->toBe('ab');
    expect(ASCII::remove_invisible_characters("a\xE2%0\xE2%00\x80\xAE0\x80\xAEb", true, '?', false))
        ->toBe("a\xE2%0\xE2?\x80\xAE0\x80\xAEb");
    expect(ASCII::remove_invisible_characters("a\xE2%0\xE2%00\x80\xAE0\x80\x8Bb", true, '', false))->toBe('a b');
});

test('remove_invisible_characters treats %0C as whitespace without the basic control characters', function () {
    expect(ASCII::remove_invisible_characters('a%0Cb', true, '', false))->toBe('a b');
    expect(ASCII::remove_invisible_characters('a%0cb', true, '?', false))->toBe('a b');
    expect(ASCII::remove_invisible_characters('%0%0C0', true, '', false))->toBe('%0 0');

    expect(ASCII::remove_invisible_characters('a%0Cb', true))->toBe('ab');
    expect(ASCII::remove_invisible_characters('a%0Cb', true, '?'))->toBe('a?b');

    // "%0B" (vertical tab) is no whitespace in HTML
    expect(ASCII::remove_invisible_characters('a%0Bb', true, '', false))->toBe('ab');
});

test('remove_invisible_characters handles a character formed by removing an escape like the raw character', function (string $raw, string $escaped) {
    expect(ASCII::remove_invisible_characters($escaped, true, '', false))
        ->toBe(ASCII::remove_invisible_characters($raw, false, '', false))
        ->toContain(' ');
})->with([
    'zero width space' => ["\xE2\x80\x8Bx", "\xE2%00\x80\x8Bx"],
    'no-break space' => ["a\xC2\xA0b", "a\xC2%1F\xA0b"],
]);

test('remove_invisible_characters does not erase invalid UTF-8', function () {
    expect(ASCII::remove_invisible_characters("a\xE4\x01b", false, '', false))->toBe("a\xE4b");
    expect(ASCII::remove_invisible_characters("a\xE4\x01%00b", true, '', false))->toBe("a\xE4b");
    expect(ASCII::remove_invisible_characters("a\xE4\x01b", false, '?', false))->toBe("a\xE4?b");
    expect(ASCII::remove_invisible_characters("a\xE4\x0Bb", false, '', false))->toBe("a\xE4\tb");
    expect(ASCII::remove_invisible_characters("\xE4\xC2\xA0a\xE4\xE2\x80\x8Bb\xE2\x80\xAE \xE4", false, '', false))
        ->toBe("\xE4 a\xE4 b \xE4");

    $result = ASCII::remove_invisible_characters("\xFF\xFE", true, '', false);
    $error = \preg_last_error();
    expect($result)->toBe("\xFF\xFE");
    expect($error)->toBe(\PREG_NO_ERROR);

    // a long valid part needs no deep PCRE recursion
    $str = \str_repeat("Gr\xC3\xB6\xC3\x9Fe\xE2\x80\x8B \xE2\x80\x93 ", 50000);
    expect(
        ASCII::remove_invisible_characters($str . "\xE4", true, '', false)
        === \str_replace("\xE2\x80\x8B", ' ', $str) . "\xE4"
    )->toBeTrue();
});

test('remove_invisible_characters checks characters joined in invalid UTF-8', function (string $input, bool $urlEncoded, string $replacement, string $expected) {
    expect(ASCII::remove_invisible_characters($input, $urlEncoded, $replacement, false))->toBe($expected);
})->with([
    'zero width space' => ["\xE4\xE2\x00\x80\x8Bx", false, '', "\xE4 x"],
    'C1 control character' => ["\xE4\xC2\x01\x80x", false, '', "\xE4x"],
    'C1 control character, escape' => ["\xE4\xC2%00\x80x", true, '', "\xE4x"],
    'no-break space, escape' => ["\xE4\xC2%1F\xA0x", true, '', "\xE4 x"],
    'form feed does not join' => ["\xE4\xC2%0C\x80x", true, '', "\xE4\xC2 \x80x"],
    'replacement does not join' => ["\xE4\xC2\x01\x80x", false, '?', "\xE4\xC2?\x80x"],
    'replacement does not join, escape' => ["\xE4\xC2%00\x80x", true, '?', "\xE4\xC2?\x80x"],
    'bidi control formed by removing another one' => ["\xE4\xE2\xE2\x80\xAE\x80\xAEx", false, '', "\xE4x"],
]);

test('remove_invisible_characters checks every character if invalid UTF-8 keeps joining', function () {
    // "\xE2%00\x80\xAE" => U+202E => "" => "%00" => "" => U+2028 (LINE SEPARATOR) => "\n"
    $chain = "\xE2%0\xE2%00\x80\xAE0\x80\xA8";
    expect(ASCII::remove_invisible_characters("a{$chain}b", true, '', false))->toBe("a\nb");
    expect(ASCII::remove_invisible_characters("a{$chain}%0%000\x7F\xC2\x01\xADb", true, '', false))->toBe("a\nb");
    expect(ASCII::remove_invisible_characters("a{$chain}\x7Fb", true, '', true))
        ->toBe("a\xE2%0\xE2\x80\xAE0\x80\xA8b");

    // bidi controls are removed, not replaced: U+202E => "" => U+202E => "" => U+202E => ""
    expect(ASCII::remove_invisible_characters("a\xE2\xE2\xE2\xE2\x80\xAE\x80\xAE\x80\xAE\x80\xAE\x01b", false, '?', false))
        ->toBe('a?b');
});

test('remove_invisible_characters removes bidi controls and does not replace them', function () {
    expect(ASCII::remove_invisible_characters("a\xE2\x80\xAE\x01b", false, '?', false))->toBe('a?b');
    expect(ASCII::remove_invisible_characters("\xE4a\xE2\x80\xAE\x01b", false, '?', false))->toBe("\xE4a?b");
    expect(ASCII::remove_invisible_characters("\xE4a\xE2\x01\x80\xA8b", false, '', false))->toBe("\xE4a\nb");
});

test('remove_invisible_characters keeps valid UTF-8 next to escapes', function (string $input, bool $keepBasicControlCharacters, string $expected) {
    expect(ASCII::remove_invisible_characters($input, true, '', $keepBasicControlCharacters))->toBe($expected);
})->with([
    'between letters' => ['ä%00ä', false, 'ää'],
    'after ASCII' => ['x%01ä', false, 'xä'],
    'form feed' => ['ä%0cx', false, 'ä x'],
    'at the end' => ['ä%1f', true, 'ä'],
    'nested' => ['ä%0%000ä%25', false, 'ää%25'],
    'nested around a soft hyphen' => ["ä%0%0\u{00AD}00ä", false, 'ää'],
]);

test('remove_invisible_characters keeps clean text for all flags', function (string $input) {
    foreach ([[false, true], [true, true], [false, false], [true, false]] as [$urlEncoded, $keepBasicControlCharacters]) {
        expect(ASCII::remove_invisible_characters($input, $urlEncoded, '?', $keepBasicControlCharacters))->toBe($input);
    }
})->with([
    'ASCII' => ["Hello\tworld\r\n~ !"],
    'UTF-8' => ["Größe κόσμε 中文 e\u{0301} 😀 €"],
    'harmless escapes' => ['a%20b%09%0A%0D%2F%C3%A9%0%1'],
]);

test('remove_invisible_characters does not take whitespace or a lone control character for clean text', function (string $character, string $expected) {
    expect(ASCII::remove_invisible_characters("a{$character}b", false, '?', false))->toBe($expected);
})->with([
    'halfwidth hangul filler, a letter for Unicode' => ["\u{FFA0}", 'a b'],
    'ideographic space' => ["\u{3000}", 'a b'],
    'line separator' => ["\u{2028}", "a\nb"],
    'vertical tab' => ["\x0B", "a\tb"],
    'form feed' => ["\x0C", "a\nb"],
    'bidi control' => ["\u{202E}", 'ab'],
    'soft hyphen' => ["\u{00AD}", 'a?b'],
    'next line, whitespace for PCRE' => ["\u{0085}", "a\u{0085}b"],
    'delete' => ["\x7F", 'a?b'],
]);

test('remove_invisible_characters returns the input unchanged if PCRE fails', function () {
    // A separate process: an already compiled (JIT) pattern ignores "pcre.backtrack_limit", and Pest needs PCRE itself.
    $code = 'require $argv[1];'
        . '$out = [];'
        . 'foreach ([["a\x01b%00c", true], ["a\x01b%00c", false], ["a\x01b%00c\xFF", false]] as [$str, $keep]) {'
        . '    $result = \voku\helper\ASCII::remove_invisible_characters($str, true, "", $keep);'
        . '    $out[] = [$result === $str, preg_last_error() !== PREG_NO_ERROR];'
        . '}'
        . 'echo json_encode($out);';

    $process = \proc_open(
        [\PHP_BINARY, '-d', 'pcre.jit=0', '-d', 'pcre.backtrack_limit=0', '-r', $code, '--', \dirname(__DIR__) . '/src/voku/helper/ASCII.php'],
        [1 => ['pipe', 'w']],
        $pipes
    );
    $output = \stream_get_contents($pipes[1]);
    \proc_close($process);

    expect($output)->toBe('[[true,true],[true,true],[true,true]]');
});
