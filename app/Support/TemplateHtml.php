<?php

namespace App\Support;

use App\Http\Controllers\Gestionale\TemplateImageController;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans the HTML of the template editor before it is stored: only text formatting,
 * lists, tables, links and the fields of the evaluation sheets (SI/NO, NPRS, scelta multipla) survive. No
 * scripts, event handlers or iframes; images only from this site or https; the inline styles and classes are
 * limited to the few the editor itself writes.
 */
class TemplateHtml
{
    private const ELEMENTS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'div', 'font',
        'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'hr',
    ];

    private const STYLE_PROPERTIES = ['font-size', 'color', 'text-align', 'margin-left', 'padding-left', 'font-weight', 'font-style', 'text-decoration', 'width', 'background-color', 'line-height'];

    /** @param  bool  $images  images are kept only in the evaluation sheets (the Modulistica PDFs have none) */
    public static function sanitize(?string $html, bool $images = false): string
    {
        if (blank($html)) {
            return '';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            // Images: uploaded ones (relative address on this site) or https links. No data: URIs.
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias()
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

        if ($images) {
            $config = $config->allowElement('img', ['src', 'alt', 'width', 'height', 'style']);
        }

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        $clean = preg_replace_callback('/\sstyle="([^"]*)"/i', fn (array $m) => self::style($m[1]), $clean);

        // The uploaded images by their address without extension (see TemplateImageController).
        $clean = TemplateImageController::withoutExtensions($clean);

        // Images come from the editor's uploads or from an https address; nothing else.
        $clean = preg_replace_callback('/<img\b[^>]*>/i', fn (array $m) => preg_match('#\ssrc="(https://|/gestionale/editor/immagini/)#i', $m[0]) ? $m[0] : '', $clean);

        // Image sizes are plain numbers of pixels.
        $clean = preg_replace_callback('/\s(width|height)="([^"]*)"/i', fn (array $m) => preg_match('/^\d{1,4}$/', $m[2]) ? $m[0] : '', $clean);

        return preg_replace_callback('/\sclass="([^"]*)"/i', fn (array $m) => self::classes($m[1]), $clean);
    }

    /** Only the classes of the editor's own fields (gest-yn…, gest-nprs…, gest-mc…, gest-total…, gest-section…, gest-tabbox…) are kept. */
    private static function classes(string $classes): string
    {
        $kept = array_filter(preg_split('/\s+/', trim($classes)), fn (string $class) => preg_match('/^gest-(yn|nprs|mc|total|section|tabbox)(-[a-z]+)*$/', $class));

        return $kept ? ' class="'.implode(' ', $kept).'"' : '';
    }

    /** Keeps only whitelisted CSS properties with harmless values (no url(), expressions, etc.). */
    private static function style(string $style): string
    {
        $kept = [];

        foreach (explode(';', html_entity_decode($style)) as $declaration) {
            [$property, $value] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);
            // The editor (execCommand with styleWithCSS) writes underline and strikethrough as
            // text-decoration-line: kept as text-decoration, which the PDFs (dompdf) know too.
            if ($property === 'text-decoration-line') {
                $property = 'text-decoration';
            }

            if (in_array($property, self::STYLE_PROPERTIES, true) && preg_match('/^[#\w\s.,%()-]{1,60}$/', $value) && ! preg_match('/url|expression|javascript/i', $value)) {
                $kept[] = "{$property}: {$value}";
            }
        }

        return $kept ? ' style="'.e(implode('; ', $kept)).'"' : '';
    }
}
