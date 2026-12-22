<?php
/**
 * CKEditor HTML Sanitizer using DOMDocument allowlist
 */

function sanitizeHtml(?string $html): string
{
    $html = trim((string) $html);
    if ($html === '') {
        return '';
    }

    $allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'div', 'span', 'hr', 'pre', 'code'
    ];

    $allowedAttrs = [
        'a'          => ['href', 'title', 'target', 'rel'],
        'img'        => ['src', 'alt', 'title', 'width', 'height', 'class', 'loading'],
        'table'      => ['class'],
        'th'         => ['colspan', 'rowspan', 'scope'],
        'td'         => ['colspan', 'rowspan'],
        'div'        => ['class'],
        'span'       => ['class'],
        'p'          => ['class'],
        'figure'     => ['class'],
        'figcaption' => ['class'],
    ];

    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><body><div id="__root__">' . $html . '</div></body></html>';
    $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('__root__');
    if (!$root) {
        return strip_tags($html);
    }

    sanitizeNodeChildren($root, $allowedTags, $allowedAttrs);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return $out;
}

function sanitizeNodeChildren(DOMNode $parent, array $allowedTags, array $allowedAttrs): void
{
    $children = [];
    foreach ($parent->childNodes as $child) {
        $children[] = $child;
    }

    foreach ($children as $node) {
        if ($node->nodeType === XML_TEXT_NODE) {
            continue;
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            $parent->removeChild($node);
            continue;
        }

        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowedTags, true)) {
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form'], true)) {
                $parent->removeChild($node);
                continue;
            }
            // Unwrap disallowed formatting tags while preserving text/children
            sanitizeNodeChildren($node, $allowedTags, $allowedAttrs);
            while ($node->firstChild) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);
            continue;
        }

        // Filter attributes
        $tagAllowed = $allowedAttrs[$tag] ?? [];
        $attrsToRemove = [];
        if ($node->hasAttributes()) {
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                $attrVal  = trim($attr->nodeValue);
                if (!in_array($attrName, $tagAllowed, true)) {
                    $attrsToRemove[] = $attr->nodeName;
                    continue;
                }
                if (in_array($attrName, ['href', 'src'], true)) {
                    if (preg_match('/^\s*(javascript|vbscript|data):/i', $attrVal)) {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                }
            }
        }
        foreach ($attrsToRemove as $rm) {
            $node->removeAttribute($rm);
        }

        // Enforce alt & lazy loading on CKEditor images
        if ($tag === 'img') {
            $alt = trim($node->getAttribute('alt'));
            if ($alt === '') {
                $node->setAttribute('alt', 'Content illustration');
            }
            $node->setAttribute('loading', 'lazy');
        }

        if ($tag === 'a' && $node->getAttribute('target') === '_blank') {
            $node->setAttribute('rel', 'noopener noreferrer');
        }

        sanitizeNodeChildren($node, $allowedTags, $allowedAttrs);
    }
}

/**
 * Validate that every <img> inside CKEditor HTML has a non-empty alt attribute
 */
function ckeImagesHaveAlt(?string $html): bool
{
    $html = trim((string) $html);
    if ($html === '' || stripos($html, '<img') === false) {
        return true;
    }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML(mb_convert_encoding('<div>' . $html . '</div>', 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $imgs = $dom->getElementsByTagName('img');
    foreach ($imgs as $img) {
        if (trim($img->getAttribute('alt')) === '') {
            return false;
        }
    }
    return true;
}
