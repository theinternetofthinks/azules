<?php
/**
 * Limpia el HTML que viene de WordPress cuando el texto se ha pegado desde Word / Google Docs:
 * quita los estilos en línea de texto (font-size, font-family, line-height, colores...),
 * desenvuelve los <span>/<font> que quedan vacíos de atributos y conserva negritas/cursivas.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class WpContentCleaner
{
    /** Etiquetas de texto a las que se les quita el style */
    private const TEXT_TAGS = [
        'span', 'font', 'p', 'b', 'strong', 'i', 'em', 'u', 'a', 'div', 'li', 'ul', 'ol',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'td', 'th', 'tr', 'table', 'br', 'sup', 'sub',
    ];

    /** Propiedades que sí respetamos */
    private const KEEP_PROPS = ['text-align'];

    public static function clean(string $html): string
    {
        if (trim($html) === '' || !class_exists('DOMDocument')) {
            return $html;
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML(
            '<?xml encoding="utf-8"?><div id="wpbp-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('wpbp-root');
        if (!$root) {
            return $html;
        }

        $xpath = new DOMXPath($doc);

        // <meta> y similares que mete Google Docs
        foreach (iterator_to_array($xpath->query('.//meta|.//style|.//*[name()="o:p"]', $root) ?: []) as $n) {
            $n->parentNode->removeChild($n);
        }

        foreach (iterator_to_array($xpath->query('.//*[@style]', $root)) as $el) {
            /** @var DOMElement $el */
            $tag = strtolower($el->nodeName);
            if (!in_array($tag, self::TEXT_TAGS, true)) {
                continue; // img, figure, iframe, video... se dejan como están
            }

            $props = self::parseStyle($el->getAttribute('style'));
            $weight = strtolower($props['font-weight'] ?? '');
            $isBold = $weight === 'bold' || (is_numeric($weight) && (int) $weight >= 600);
            $isNormal = $weight === 'normal' || $weight === '400';
            $isItalic = strtolower($props['font-style'] ?? '') === 'italic';

            $keep = [];
            foreach (self::KEEP_PROPS as $k) {
                if (isset($props[$k])) {
                    $keep[] = $k . ':' . $props[$k];
                }
            }
            if ($keep) {
                $el->setAttribute('style', implode(';', $keep));
            } else {
                $el->removeAttribute('style');
            }

            // <b style="font-weight:normal" id="docs-internal-guid-..."> de Google Docs
            if (($tag === 'b' || $tag === 'strong') && $isNormal) {
                self::unwrap($el);
                continue;
            }

            if ($tag === 'span' || $tag === 'font') {
                $replacement = null;
                if ($isBold && $isItalic) {
                    $replacement = $doc->createElement('strong');
                    $em = $doc->createElement('em');
                    $replacement->appendChild($em);
                    self::moveChildren($el, $em);
                } elseif ($isBold) {
                    $replacement = $doc->createElement('strong');
                    self::moveChildren($el, $replacement);
                } elseif ($isItalic) {
                    $replacement = $doc->createElement('em');
                    self::moveChildren($el, $replacement);
                }
                if ($replacement) {
                    $el->parentNode->replaceChild($replacement, $el);
                }
            }
        }

        // <span> / <font> sin atributos útiles → fuera
        foreach (iterator_to_array($xpath->query('.//span|.//font', $root)) as $el) {
            if ($el->parentNode && !self::hasUsefulAttributes($el)) {
                self::unwrap($el);
            }
        }

        // id="docs-internal-guid-..."
        foreach (iterator_to_array($xpath->query('.//*[starts-with(@id,"docs-internal-guid")]', $root)) as $el) {
            $el->removeAttribute('id');
            if (in_array(strtolower($el->nodeName), ['b', 'span'], true) && !$el->hasAttributes()) {
                self::unwrap($el);
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function parseStyle(string $style): array
    {
        $props = [];
        foreach (explode(';', $style) as $decl) {
            $parts = explode(':', $decl, 2);
            if (count($parts) === 2) {
                $props[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
        }

        return $props;
    }

    private static function hasUsefulAttributes(DOMElement $el): bool
    {
        foreach ($el->attributes as $attr) {
            if (!in_array($attr->name, ['dir', 'lang', 'face', 'size', 'color'], true)) {
                return true;
            }
        }

        return false;
    }

    private static function moveChildren(DOMNode $from, DOMNode $to): void
    {
        while ($from->firstChild) {
            $to->appendChild($from->firstChild);
        }
    }

    private static function unwrap(DOMNode $el): void
    {
        $parent = $el->parentNode;
        if (!$parent) {
            return;
        }
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }
}
