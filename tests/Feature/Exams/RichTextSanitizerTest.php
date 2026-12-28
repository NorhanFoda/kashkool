<?php

use App\Actions\Exams\SanitizeRichText;

function cleanRichText(?string $html): string
{
    return app(SanitizeRichText::class)->handle($html);
}

test('the formatting the editor offers is kept', function () {
    $html = '<p>Hello <strong>world</strong> <em>a</em> <u>b</u></p><ul><li>one</li><li>two</li></ul><ol><li>three</li></ol><p>line<br>break</p>';

    expect(cleanRichText($html))->toBe($html);
});

test('bold and italic written the old way are normalised', function () {
    expect(cleanRichText('<p><b>x</b> <i>y</i></p>'))->toBe('<p><strong>x</strong> <em>y</em></p>');
});

test('arabic text and symbols come out unchanged', function () {
    expect(cleanRichText('<p>ناتج ٧ × ٨ يساوي؟</p>'))->toBe('<p>ناتج ٧ × ٨ يساوي؟</p>');
});

test('text is escaped again so it can never become markup', function () {
    expect(cleanRichText('<p>5 < 6 & 7 > 3</p>'))->toBe('<p>5 &lt; 6 &amp; 7 &gt; 3</p>')
        ->and(cleanRichText('<p>a &lt;script&gt;alert(1)&lt;/script&gt; b</p>'))->toBe('<p>a &lt;script&gt;alert(1)&lt;/script&gt; b</p>');
});

test('markup tricks are removed and nothing but the allowed tags without attributes is left', function (string $dirty) {
    // The visible text comes first: an unclosed tag may swallow what follows it, which is the safe way to fail.
    $clean = cleanRichText('Hi'.$dirty);

    expect($clean)->toContain('Hi')
        ->and($clean)->not->toMatch('/<(script|iframe|svg|math|style|img|a|form|input|object|embed|link|meta|span|div)\b/i')
        ->and($clean)->not->toMatch('/\s(on[a-z]+|href|src|style|class|id)\s*=/i')
        ->and(strtolower($clean))->not->toContain('javascript:')
        ->and($clean)->not->toContain('<!--');

    preg_match_all('/<\/?([a-z0-9]+)/i', $clean, $tags);

    expect(array_diff(array_map('strtolower', $tags[1]), ['p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li']))->toBe([]);
})->with([
    'script' => ['<script>alert(1)</script>'],
    'script with an event' => ['<p onclick="alert(1)">x</p><script src="https://evil.test/x.js"></script>'],
    'image with onerror' => ['<img src=x onerror=alert(1)>'],
    'javascript link' => ['<a href="javascript:alert(1)">click</a>'],
    'link with data url' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>'],
    'iframe' => ['<iframe src="https://evil.test"></iframe>'],
    'svg onload' => ['<svg onload=alert(1)><circle/></svg>'],
    'math' => ['<math><mtext><script>alert(1)</script></mtext></math>'],
    'style block' => ['<style>body{display:none}</style>'],
    'style attribute' => ['<p style="position:fixed;top:0">x</p>'],
    'form with input' => ['<form action="https://evil.test"><input name="a"></form>'],
    'object and embed' => ['<object data="x"></object><embed src="x">'],
    'comment' => ['<!-- hidden -->'],
    'conditional comment' => ['<!--[if IE]><script>alert(1)</script><![endif]-->'],
    'link and meta tags' => ['<link rel="stylesheet" href="x"><meta http-equiv="refresh" content="0;url=x">'],
    'wrapper tags' => ['<div class="a" id="b"><span style="color:red">'],
    'broken script' => ['<<script>script>alert(1)//<</script>/script>'],
    'upper case' => ['<SCRIPT>alert(1)</SCRIPT><IMG SRC=x ONERROR=alert(1)>'],
    'template' => ['<template><script>alert(1)</script></template>'],
    'noscript' => ['<noscript><p title="</noscript><img src=x onerror=alert(1)>"></noscript>'],
]);

test('an unknown wrapper is removed and its text kept', function () {
    expect(cleanRichText('<div>Hello <span class="x">there</span></div>'))->toBe('Hello there');
});

test('broken or unbalanced markup comes out balanced', function () {
    $clean = cleanRichText('<p><strong>bold<p>next<ul><li>a<li>b');

    foreach (['p', 'strong', 'ul', 'li'] as $tag) {
        expect(substr_count($clean, "<{$tag}>"))->toBe(substr_count($clean, "</{$tag}>"));
    }
});

test('a text with nothing visible left is an empty string', function (?string $html) {
    expect(cleanRichText($html))->toBe('');
})->with([
    'null' => [null],
    'empty' => [''],
    'spaces' => ['   '],
    'empty paragraph' => ['<p></p>'],
    'only a line break' => ['<p><br></p>'],
    'only a non-breaking space' => ['<p>&nbsp;</p>'],
    'only a script' => ['<script>alert(1)</script>'],
    'only an image' => ['<img src=x>'],
]);
