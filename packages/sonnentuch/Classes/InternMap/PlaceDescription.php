<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\InternMap;

/**
 * The KML description from NAV is HTML: lines split by <br />, the contact first, then visit notes after <hr />.
 * It is rebuilt as escaped text; only <br>, <hr>, <b> and links to mail, phone and web survive, as in the old map.
 */
final class PlaceDescription
{
    /**
     * @return array{html: string, contact: string, category: string} the full description; its first block, the contact,
     *     without the category line; the category line as plain text
     */
    public static function format(string $raw): array
    {
        $blocks = [];
        $contact = '';
        $category = '';
        foreach (preg_split('~<hr\s*/?>~i', $raw) ?: [] as $block) {
            $lines = [];
            $contactLines = [];
            foreach (preg_split('~<br\s*/?>~i', $block) ?: [] as $line) {
                $isBold = preg_match('~^\s*<b>.*</b>\s*$~is', $line) === 1;
                $text = html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim((string)preg_replace('/\s+/u', ' ', $text));
                if ($text === '') {
                    continue;
                }
                $html = $isBold ? '<b>' . self::linkify($text) . '</b>' : self::linkify($text);
                $lines[] = $html;
                // «200631 / DM / Rot»: customer number, field staff and the category, which is also the pin colour.
                if ($blocks === [] && $category === '' && preg_match('~^\d+\s*/[^/]*/~', $text) === 1) {
                    $category = $text;
                } else {
                    $contactLines[] = $html;
                }
            }
            if ($lines !== []) {
                if ($blocks === []) {
                    $contact = implode('<br>', $contactLines);
                }
                $blocks[] = implode('<br>', $lines);
            }
        }
        return ['html' => implode('<hr>', $blocks), 'contact' => $contact, 'category' => $category];
    }

    private static function linkify(string $text): string
    {
        if (filter_var($text, FILTER_VALIDATE_EMAIL) !== false) {
            return '<a href="mailto:' . self::escape($text) . '">' . self::escape($text) . '</a>';
        }
        // NAV also holds bare domains («example.ch»); lower case only, so «St.Gallen» stays text.
        if (preg_match('~^(?:https?://|www\.)[^\s<>"]+$~i', $text) === 1
            || preg_match('~^(?:[a-z0-9-]+\.)+[a-z]{2,6}(?:/[^\s<>"]*)?$~', $text) === 1
        ) {
            $url = preg_match('~^https?://~i', $text) === 1 ? $text : 'https://' . $text;
            // Shown as «example.ch»: NAV holds «www.example.ch» as well as «https://example.ch/».
            $label = rtrim((string)preg_replace('~^(?:https?://)?(?:www\.)?~i', '', $text), '/');
            return '<a href="' . self::escape($url) . '" target="_blank" rel="noopener noreferrer">' . self::escape($label) . '</a>';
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
