<?php

namespace App\Support;

class BeritaContentSanitizer
{
    private const TAGS = [
        'a', 'blockquote', 'br', 'em', 'h1', 'h2', 'h3', 'i', 'li', 'ol',
        'p', 's', 'span', 'strong', 'u', 'ul',
    ];

    private const DROP_TAGS = [
        'embed', 'iframe', 'math', 'object', 'script', 'style', 'svg', 'template',
    ];

    public function sanitize(string $html): string
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $document->loadHTML(
                '<!doctype html><html><body>'.$html.'</body></html>',
                LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
            $body = $document->getElementsByTagName('body')->item(0);
            if (! $body) {
                return '';
            }

            foreach (iterator_to_array($body->childNodes) as $child) {
                $this->sanitizeNode($child);
            }

            $plainText = html_entity_decode(strip_tags($document->saveHTML($body)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (trim(str_replace("\xC2\xA0", ' ', $plainText)) === '') {
                return '';
            }

            $content = '';
            foreach ($body->childNodes as $child) {
                $content .= $document->saveHTML($child);
            }

            return $content;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }
    }

    private function sanitizeNode(\DOMNode $node): void
    {
        if ($node instanceof \DOMText) {
            return;
        }

        if (! $node instanceof \DOMElement) {
            $node->parentNode?->removeChild($node);

            return;
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_TAGS, true)) {
            $node->parentNode?->removeChild($node);

            return;
        }

        foreach (iterator_to_array($node->childNodes) as $child) {
            $this->sanitizeNode($child);
        }

        $parent = $node->parentNode;
        if (! in_array($tag, self::TAGS, true)) {
            while ($node->firstChild) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);

            return;
        }

        $href = $tag === 'a' ? $this->safeLink($node->getAttribute('href')) : null;
        $style = in_array($tag, ['h1', 'h2', 'h3', 'p', 'span'], true)
            ? $this->safeStyle($node->getAttribute('style'))
            : '';

        while ($node->attributes->length > 0) {
            $node->removeAttributeNode($node->attributes->item(0));
        }

        if ($href) {
            $node->setAttribute('href', $href);
            $node->setAttribute('rel', 'noopener noreferrer');
        }
        if ($style !== '') {
            $node->setAttribute('style', $style);
        }
    }

    private function safeLink(string $href): ?string
    {
        $href = trim($href);
        $parts = parse_url($href);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (in_array($scheme, ['http', 'https'], true)
            && isset($parts['host'])
            && filter_var($href, FILTER_VALIDATE_URL) !== false) {
            return $href;
        }

        if ($scheme === 'mailto'
            && isset($parts['path'])
            && filter_var($parts['path'], FILTER_VALIDATE_EMAIL) !== false) {
            return $href;
        }

        return null;
    }

    private function safeStyle(string $style): string
    {
        $safe = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if ($property === 'text-align' && in_array(strtolower($value), ['center', 'justify', 'left', 'right'], true)) {
                $safe[] = $property.': '.strtolower($value);
            } elseif (in_array($property, ['background-color', 'color'], true)) {
                $color = $this->safeColor($value);
                if ($color !== null) {
                    $safe[] = $property.': '.$color;
                }
            }
        }

        return implode('; ', $safe);
    }

    private function safeColor(string $color): ?string
    {
        $color = strtolower(trim($color));
        if (preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?$/', $color) === 1) {
            return $color;
        }

        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $color, $matches) === 1
            && max((int) $matches[1], (int) $matches[2], (int) $matches[3]) <= 255) {
            return sprintf('rgb(%d, %d, %d)', $matches[1], $matches[2], $matches[3]);
        }

        return null;
    }
}
