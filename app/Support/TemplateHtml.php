<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans the HTML of the template editor before it is stored: only text formatting,
 * lists, tables, links and the fields of the evaluation sheets (SI/NO, NPRS, scelta multipla) survive. No
 * scripts, event handlers, iframes or images; the inline styles and classes are
 * limited to the few the editor itself writes.
 */
class TemplateHtml
{
    private const ELEMENTS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'div', 'font',
        'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'hr',
    ];

    private const STYLE_PROPERTIES = ['font-size', 'color', 'text-align', 'margin-left', 'padding-left', 'font-weight', 'font-style', 'text-decoration', 'width'];

    public static function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks(false)
            ->withMaxInputLength(1_000_000);

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element, ['style']);
        }

        $config = $config
            // Fields of the evaluation sheets: <div class="gest-yn|gest-nprs|gest-mc" data-field="yesno|nprs|choice" data-default="…">.
            ->allowElement('div', ['style', 'class', 'data-field', 'data-default'])
            ->allowElement('p', ['style', 'class'])
            ->allowElement('span', ['style', 'class', 'data-value'])
            ->allowElement('a', ['href', 'style'])
            ->allowElement('td', ['style', 'colspan', 'rowspan'])
            ->allowElement('th', ['style', 'colspan', 'rowspan'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank');

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        $clean = preg_replace_callback('/\sstyle="([^"]*)"/i', fn (array $m) => self::style($m[1]), $clean);

        return preg_replace_callback('/\sclass="([^"]*)"/i', fn (array $m) => self::classes($m[1]), $clean);
    }

    /** Only the classes of the editor's own fields (gest-yn…, gest-nprs…, gest-mc…) are kept. */
    private static function classes(string $classes): string
    {
        $kept = array_filter(preg_split('/\s+/', trim($classes)), fn (string $class) => preg_match('/^gest-(yn|nprs|mc)(-[a-z]+)?$/', $class));

        return $kept ? ' class="'.implode(' ', $kept).'"' : '';
    }

    /** Keeps only whitelisted CSS properties with harmless values (no url(), expressions, etc.). */
    private static function style(string $style): string
    {
        $kept = [];

        foreach (explode(';', html_entity_decode($style)) as $declaration) {
            [$property, $value] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);

            if (in_array($property, self::STYLE_PROPERTIES, true) && preg_match('/^[#\w\s.,%()-]{1,60}$/', $value) && ! preg_match('/url|expression|javascript/i', $value)) {
                $kept[] = "{$property}: {$value}";
            }
        }

        return $kept ? ' style="'.e(implode('; ', $kept)).'"' : '';
    }
}
