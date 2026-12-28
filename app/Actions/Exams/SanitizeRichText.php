<?php

namespace App\Actions\Exams;

use DOMDocument;
use DOMNode;
use DOMText;

/**
 * Cleans the rich text of an exam question before it is stored. The browser is never trusted: the text is
 * parsed and rebuilt from scratch, so the result holds only the tags below, written without any attribute
 * (no links, images, styles or event handlers), and every piece of text is escaped again.
 *
 * Dangerous elements are removed together with their content; any other unknown tag is removed and its text
 * kept. A text with nothing visible left becomes an empty string.
 */
class SanitizeRichText
{
    /** Allowed tags, mapped to the tag written out (bold and italic are normalised). */
    private const array ALLOWED = [
        'p' => 'p',
        'br' => 'br',
        'strong' => 'strong',
        'b' => 'strong',
        'em' => 'em',
        'i' => 'em',
        'u' => 'u',
        'ul' => 'ul',
        'ol' => 'ol',
        'li' => 'li',
    ];

    /** Removed together with everything inside them. */
    private const array DROPPED = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'svg', 'math', 'template',
        'noscript', 'textarea', 'select', 'option', 'button', 'input', 'audio', 'video', 'canvas', 'head',
        'title', 'meta', 'link', 'base', 'form',
    ];

    public function handle(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        if ($body === null) {
            return '';
        }

        $clean = $this->clean($body);

        // Nothing but empty paragraphs, line breaks or spaces counts as no text at all.
        $visible = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\x{00A0}]/u', $visible) === 1 ? $clean : '';
    }

    private function clean(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $output .= htmlspecialchars($child->data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                continue;
            }

            // Comments, processing instructions and anything else that is not an element are dropped.
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROPPED, true)) {
                continue;
            }

            if ($tag === 'br') {
                $output .= '<br>';

                continue;
            }

            $inner = $this->clean($child);
            $allowed = self::ALLOWED[$tag] ?? null;

            $output .= $allowed === null ? $inner : "<{$allowed}>{$inner}</{$allowed}>";
        }

        return $output;
    }
}
