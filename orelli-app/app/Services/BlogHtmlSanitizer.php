<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps only what the blog editor can produce (including text pasted from Word), so no script
 * or page-breaking style can ever reach the storefront.
 */
class BlogHtmlSanitizer implements AttributeSanitizerInterface
{
    private const MAX_LENGTH = 1_000_000;

    private const STYLES = [
        'text-align' => '/^(left|center|right|justify)$/i',
        'color' => '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i',
        'background-color' => '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i',
        'font-size' => '/^(1[0-9]|[2-4][0-9])px$/',
    ];

    public function clean(?string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(self::MAX_LENGTH)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withAttributeSanitizer($this);

        foreach (['p', 'h2', 'h3', 'h4', 'span', 'mark'] as $tag) {
            $config = $config->allowElement($tag, ['style']);
        }
        foreach (['strong', 'b', 'em', 'i', 'u', 's', 'br', 'hr', 'ul', 'li', 'blockquote', 'code', 'pre', 'table', 'thead', 'tbody', 'tr'] as $tag) {
            $config = $config->allowElement($tag);
        }
        $config = $config
            ->allowElement('ol', ['start'])
            ->allowElement('a', ['href', 'title', 'target'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height'])
            ->allowElement('th', ['colspan', 'rowspan', 'style'])
            ->allowElement('td', ['colspan', 'rowspan', 'style'])
            ->forceAttribute('a', 'rel', 'noopener')
            ->blockElement('div')
            ->blockElement('h1');

        return trim((new HtmlSanitizer($config))->sanitize((string) $html));
    }

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$name, $setting] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $name = strtolower($name);
            if (isset(self::STYLES[$name]) && preg_match(self::STYLES[$name], $setting) === 1) {
                $kept[] = $name.': '.$setting;
            }
        }

        return $kept === [] ? null : implode('; ', $kept);
    }
}
