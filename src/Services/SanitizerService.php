<?php
namespace Sjm\Services;

use DOMDocument;
use DOMXPath;

class SanitizerService {

    private static array $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'em' => [], 'b' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'h5' => [], 'h6' => [], 'blockquote' => [], 'a' => ['href', 'title', 'target'],
    ];

    private static array $blacklistedContentTags = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'meta', 'link'
    ];

    public static function sanitizeHtml(string $html): string {
        if (empty(trim($html))) return '';

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        
        // Use mb_encode_numericentity as a non-deprecated alternative to HTML-ENTITIES
        $encodedHtml = mb_encode_numericentity($html, [0x80, 0x10ffff, 0, 0x1fffff], 'UTF-8');
        
        // Load with a single root div for easier management
        $dom->loadHTML('<div id="sanitization-wrapper">' . $encodedHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $elements = $xpath->query('//*');

        // Iterate backwards through all elements
        for ($i = $elements->length - 1; $i >= 0; $i--) {
            $node = $elements->item($i);
            
            // Skip the wrapper
            if ($node->nodeName === 'div' && $node->getAttribute('id') === 'sanitization-wrapper') {
                continue;
            }

            // 1. Remove blacklisted tags and their content
            if (in_array(strtolower($node->nodeName), self::$blacklistedContentTags)) {
                $node->parentNode->removeChild($node);
                continue;
            }

            // 2. Remove non-whitelisted tags but keep content
            if (!isset(self::$allowed[strtolower($node->nodeName)])) {
                while ($node->hasChildNodes()) {
                    $node->parentNode->insertBefore($node->firstChild, $node);
                }
                $node->parentNode->removeChild($node);
                continue;
            }

            // 3. Sanitize attributes
            $allowedAttrs = self::$allowed[strtolower($node->nodeName)];
            if ($node->hasAttributes()) {
                for ($j = $node->attributes->length - 1; $j >= 0; $j--) {
                    $attr = $node->attributes->item($j);
                    $attrName = strtolower($attr->name);
                    
                    if (!in_array($attrName, $allowedAttrs) || str_starts_with($attrName, 'on')) {
                        $node->removeAttribute($attr->name);
                        continue;
                    }
                    
                    if ($attrName === 'href') {
                        if (preg_match('/^\s*(javascript|data|vbscript):/i', $attr->value)) {
                            $node->removeAttribute($attr->name);
                        }
                    }

                    if ($node->nodeName === 'a' && $attrName === 'target' && $attr->value === '_blank') {
                        $node->setAttribute('rel', 'noopener noreferrer');
                    }
                }
            }
        }

        // Get the wrapper back
        $wrapper = null;
        $divs = $dom->getElementsByTagName('div');
        foreach ($divs as $div) {
            if ($div->getAttribute('id') === 'sanitization-wrapper') {
                $wrapper = $div;
                break;
            }
        }

        if (!$wrapper) return '';

        $output = '';
        foreach ($wrapper->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    public static function cleanString(string $string): string {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }
}
