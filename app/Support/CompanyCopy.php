<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class CompanyCopy
{
    public static function html(string $text, ?string $formatted = null): string
    {
        if ($formatted !== null) {
            return self::sanitize($formatted);
        }

        $paragraphs = preg_split('/\R+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(fn (string $paragraph): string => '<p>'.e($paragraph).'</p>', $paragraphs));
    }

    public static function text(string $html): string
    {
        $html = str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
    }

    public static function sanitize(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href'])
            ->allowRelativeLinks()
            ->withMaxInputLength(250000);

        foreach (['p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li'] as $element) {
            $config = $config->allowElement($element);
        }

        return (new HtmlSanitizer($config))->sanitize($html);
    }
}
