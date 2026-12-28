<?php

declare(strict_types=1);

namespace App\Shared\Support;

use DOMElement;
use DOMNode;
use Illuminate\Support\Str;
use Masterminds\HTML5;

/**
 * Sanitizador de HTML basado en listas blancas (allowlist) para contenido
 * generado por usuarios (noticias, conocimiento, documentación).
 *
 * - Etiquetas peligrosas se eliminan junto con su contenido.
 * - Etiquetas desconocidas se desenvuelven conservando su texto.
 * - Solo se conservan atributos explícitamente permitidos por etiqueta.
 * - URLs con esquemas no permitidos (javascript:, data:, vbscript:, etc.) se eliminan.
 */
final class HtmlSanitizer
{
    /**
     * Etiquetas permitidas para contenido enriquecido.
     *
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'div', 'span',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'code', 'pre',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'img',
    ];

    /**
     * Etiquetas eliminadas junto con todo su contenido.
     *
     * @var list<string>
     */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option', 'optgroup',
        'link', 'meta', 'base', 'title', 'head', 'noscript', 'template',
        'video', 'audio', 'source', 'track', 'canvas',
        'svg', 'math', 'frame', 'frameset',
    ];

    /**
     * Atributos permitidos por etiqueta. `title` se permite globalmente.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
        'ol' => ['start'],
    ];

    /**
     * @var list<string>
     */
    private const GLOBAL_ATTRIBUTES = ['title'];

    /**
     * @var list<string>
     */
    private const ALLOWED_LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * @var list<string>
     */
    private const ALLOWED_IMAGE_SCHEMES = ['http', 'https'];

    /**
     * Sanitiza un fragmento HTML.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $html5 = new HTML5;
        $fragment = $html5->loadHTMLFragment($html);

        self::cleanNode($fragment);

        return trim($html5->saveHTML($fragment));
    }

    /**
     * Convierte Markdown a HTML y lo sanitiza con la misma allowlist.
     */
    public static function sanitizeMarkdown(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        return self::sanitize(Str::markdown($markdown));
    }

    private static function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($child);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Desenvolver etiquetas desconocidas conservando su contenido ya limpio.
                self::cleanNode($child);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::cleanNode($child);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            self::GLOBAL_ATTRIBUTES,
            self::ALLOWED_ATTRIBUTES[$tag] ?? [],
        );

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->nodeName);

                continue;
            }

            if ($name === 'href' || $name === 'src') {
                $schemes = $name === 'href'
                    ? self::ALLOWED_LINK_SCHEMES
                    : self::ALLOWED_IMAGE_SCHEMES;

                $safeUrl = self::sanitizeUrl($attribute->nodeValue ?? '', $schemes);

                if ($safeUrl === null) {
                    $element->removeAttribute($attribute->nodeName);
                } else {
                    $element->setAttribute($attribute->nodeName, $safeUrl);
                }

                continue;
            }

            if ($name === 'target') {
                if (! in_array($attribute->nodeValue, ['_blank', '_self'], true)) {
                    $element->removeAttribute($attribute->nodeName);
                }

                continue;
            }

            if ($name === 'rel') {
                $allowedRel = ['noopener', 'noreferrer', 'nofollow', 'ugc', 'noopener noreferrer'];
                if (! in_array(strtolower(trim((string) $attribute->nodeValue)), $allowedRel, true)) {
                    $element->removeAttribute($attribute->nodeName);
                }

                continue;
            }

            if (in_array($name, ['width', 'height', 'colspan', 'rowspan', 'start'], true)) {
                if (! preg_match('/^\d{1,4}$/', trim((string) $attribute->nodeValue))) {
                    $element->removeAttribute($attribute->nodeName);
                }
            }
        }

        if ($tag === 'a' && strtolower((string) $element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /**
     * @param  list<string>  $allowedSchemes
     */
    private static function sanitizeUrl(string $url, array $allowedSchemes): ?string
    {
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = preg_replace('/[\x00-\x1F\x7F]/', '', $decoded) ?? '';
        $trimmed = trim($decoded);

        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '\\')) {
            return null;
        }

        // Quitar espacios/controles internos solo para evaluar el esquema.
        $schemeProbe = preg_replace('/[\x00-\x20\x7F]+/', '', $trimmed) ?? '';

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $schemeProbe, $matches)) {
            if (! in_array(strtolower($matches[1]), $allowedSchemes, true)) {
                return null;
            }
        }

        return $trimmed;
    }
}
