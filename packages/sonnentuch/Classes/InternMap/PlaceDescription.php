<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\InternMap;

/**
 * The KML description from NAV is HTML: lines split by <br />, the contact first, then visit notes after <hr />.
 * It is rebuilt as escaped text; only <br>, <hr>, <b> and links to mail, phone and web survive, as in the old map.
 */
final class PlaceDescription
{
    /** @return array{html: string, contact: string} the full description and its first block, the contact */
    public static function format(string $raw): array
    {
        $blocks = [];
        foreach (preg_split('~<hr\s*/?>~i', $raw) ?: [] as $block) {
            $lines = [];
            foreach (preg_split('~<br\s*/?>~i', $block) ?: [] as $line) {
                $isBold = preg_match('~^\s*<b>.*</b>\s*$~is', $line) === 1;
                $text = html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim((string)preg_replace('/\s+/u', ' ', $text));
                if ($text === '') {
                    continue;
                }
                $lines[] = $isBold ? '<b>' . self::linkify($text) . '</b>' : self::linkify($text);
            }
            if ($lines !== []) {
                $blocks[] = implode('<br>', $lines);
            }
        }
        return ['html' => implode('<hr>', $blocks), 'contact' => $blocks[0] ?? ''];
    }

    private static function linkify(string $text): string
    {
        if (filter_var($text, FILTER_VALIDATE_EMAIL) !== false) {
            return '<a href="mailto:' . self::escape($text) . '">' . self::escape($text) . '</a>';
        }
        if (preg_match('~^(?:https?://)?www\.[^\s<>"]+$~i', $text) === 1) {
            $url = preg_match('~^https?://~i', $text) === 1 ? $text : 'https://' . $text;
            return '<a href="' . self::escape($url) . '" target="_blank" rel="noopener noreferrer">' . self::escape($text) . '</a>';
        }
        if (preg_match('~^(Tel\.?|Telefon|Mobile?|Fax)\s*(\+?[\d\s/.()-]{6,})$~i', $text, $match) === 1) {
            $number = (string)preg_replace('/[^\d+]/', '', $match[2]);
            return self::escape($match[1]) . ' <a href="tel:' . self::escape($number) . '">' . self::escape(trim($match[2])) . '</a>';
        }
        return self::escape($text);
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
