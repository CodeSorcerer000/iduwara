<?php
/** Shared helpers used across the site */

// Fallbacks for hosts without the mbstring extension.
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s): int { return preg_match_all('/./su', $s) ?: 0; }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $length = null): string {
        $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode('', array_slice($chars, $start, $length));
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $s): string { return strtolower($s); }
}
if (!function_exists('mb_strpos')) {
    function mb_strpos(string $h, string $n): int|false { return strpos($h, $n); }
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function http_get(string $url): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_USERAGENT      => 'InduwraPortfolio/1.0',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code === 200) ? $body : null;
    }
    $ctx = stream_context_create(['http' => [
        'timeout' => 8,
        'header'  => "User-Agent: InduwraPortfolio/1.0\r\nAccept: application/json\r\n",
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? null : $body;
}

/**
 * Sanitize third-party article HTML with an allow-list.
 * Removes scripts, iframes, forms, inline event handlers, javascript: links, etc.
 */
function sanitize_article_html(string $html): string {
    $allowedTags = [
        'p','br','hr','h1','h2','h3','h4','h5','h6','strong','b','em','i','u','s','del','mark',
        'blockquote','pre','code','kbd','ul','ol','li','a','img','figure','figcaption',
        'table','thead','tbody','tr','th','td','div','span','sup','sub','details','summary','dl','dt','dd',
    ];
    $allowedAttrs = [
        'a'   => ['href','title'],
        'img' => ['src','alt','title','width','height'],
        'th'  => ['colspan','rowspan'], 'td' => ['colspan','rowspan'],
        'div' => ['class'], 'span' => ['class'], 'pre' => ['class'], 'code' => ['class'],
    ];

    // Without the DOM extension we can't sanitize safely: fall back to escaped plain text.
    if (!class_exists('DOMDocument')) {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
        return '<p>' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</p>';
    }

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $walk = function (DOMNode $node) use (&$walk, $allowedTags, $allowedAttrs) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) { $node->removeChild($child); continue; }
            if ($child->nodeType !== XML_ELEMENT_NODE) continue;

            $tag = strtolower($child->nodeName);

            if (in_array($tag, ['script','style','iframe','object','embed','form','input','button','textarea','select','svg','math','link','meta','base','noscript'], true)) {
                $node->removeChild($child);
                continue;
            }
            if (!in_array($tag, $allowedTags, true)) {
                // unknown tag: keep its text/children, drop the wrapper
                $walk($child);
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                if (!in_array($name, $allowedAttrs[$tag] ?? [], true)) { $child->removeAttribute($attr->nodeName); continue; }
                if ($name === 'class') {
                    $child->setAttribute('class', preg_replace('/[^a-zA-Z0-9 _-]/', '', $attr->nodeValue));
                }
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if (!preg_match('~^(https?://|mailto:|#)~i', $href)) {
                    $child->removeAttribute('href');
                } else {
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer nofollow');
                }
            }
            if ($tag === 'img') {
                $src = trim($child->getAttribute('src'));
                if (!preg_match('~^https://~i', $src)) { $node->removeChild($child); continue; }
                $child->setAttribute('loading', 'lazy');
            }
            $walk($child);
        }
    };

    $root = $doc->getElementById('root');
    if (!$root) return '';
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return $out;
}
