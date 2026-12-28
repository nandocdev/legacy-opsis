<?php

declare(strict_types=1);

use App\Shared\Support\HtmlSanitizer;

it('removes dangerous tags, event handlers and unsafe attributes', function () {
    $clean = HtmlSanitizer::sanitize(
        '<p onclick="alert(1)">Hola</p><script>alert(1)</script>'
        .'<img src="x" onerror="alert(2)"><iframe src="https://evil.test"></iframe>'
    );

    expect($clean)
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('onerror')
        ->not->toContain('<iframe')
        ->toContain('<p>Hola</p>');
});

it('removes dangerous url schemes and keeps safe links', function () {
    $clean = HtmlSanitizer::sanitize(
        '<a href="javascript:alert(1)">x</a>'
        .'<a href="jav&#x09;ascript:alert(1)">y</a>'
        .'<a href="data:text/html,<script>alert(1)</script>">z</a>'
        .'<a href="https://example.com" target="_blank">ok</a>'
        .'<a href="/docs">rel</a>'
        .'<img src="data:image/svg+xml,<svg onload=alert(1)>">'
    );

    expect($clean)
        ->not->toContain('javascript:')
        ->not->toContain('data:text/html')
        ->not->toContain('data:image')
        ->toContain('href="https://example.com"')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('href="/docs"');
});

it('sanitizes markdown output and unwraps unknown tags', function () {
    $clean = HtmlSanitizer::sanitizeMarkdown(
        "# Título\n\n<script>alert(1)</script>\n\n[malo](javascript:alert(1)) <b>ok</b> <custom>texto</custom>"
    );

    expect($clean)
        ->toContain('<h1>Título</h1>')
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->toContain('<b>ok</b>')
        ->toContain('texto')
        ->not->toContain('<custom>');
});

it('returns an empty string for empty content', function () {
    expect(HtmlSanitizer::sanitize(null))->toBe('')
        ->and(HtmlSanitizer::sanitizeMarkdown('   '))->toBe('');
});
