<?php

namespace App\Support;

/**
 * Splitst de vrij ingevoerde liturgie van een dienst in de liederen en lezingen, en de preek
 * (tekst, thema en punten). Alles vanaf 'Tekst', 'Thema' of 'Zondag 40' hoort bij de preek.
 */
class LiturgyOutline
{
    /** Opmaak die we niet zonder verlies als losse regels kunnen tonen */
    private const RICH = '~<(?:a|img|table|blockquote|pre|iframe|video|h\d|ul|s|del)\b~i';

    private const BIBLE_URL = 'https://bijbel-statenvertaling.com/statenvertaling/';

    private const LABEL = '(?:(?:schrift)?(?:lezing|lezen|gedeelte)|(?:preek)?tekst|thema)';

    private const SONG = '/^(?:psalm|psalmen|ps|gezang|lofzang|morgenzang|avondzang|bedezang)\b/iu';

    /**
     * Geeft null als de liturgie leeg is of opmaak bevat die behouden moet blijven.
     *
     * @return array{order: list<array{reading: bool, parts: list<array{text: string, url: ?string}>}>, sermon: ?array{title: string, lines: list<string>, points: list<string>}}|null
     */
    public static function parse(?string $html): ?array
    {
        $html = (string) $html;

        if (preg_match(self::RICH, $html) === 1) {
            return null;
        }

        $order = $texts = $themes = $other = $points = [];
        $inSermon = false;

        foreach (self::lines($html) as [$line, $isListItem]) {
            if (preg_match('/^(?:preek)?tekst\b\s*:?\s*(.+)$/iu', $line, $match) === 1) {
                $texts[] = $match[1];
                $inSermon = true;
            } elseif (preg_match('/^thema\b\s*:?\s*(.+)$/iu', $line, $match) === 1) {
                $themes[] = $match[1];
                $inSermon = true;
            } elseif (preg_match('/^zondag\s+\d/iu', $line) === 1) {
                $texts[] = $line;
                $inSermon = true;
            } elseif (preg_match('/^(?:schrift)?(?:lezing|lezen|gedeelte)\b\s*:?\s*(.+)$/iu', $line, $match) === 1) {
                $order[] = ['reading' => true, 'parts' => self::linked('Lezen: '.$match[1])];
            } elseif (! $inSermon || (! $isListItem && preg_match(self::SONG, $line) === 1)) {
                $order[] = ['reading' => false, 'parts' => [['text' => $line, 'url' => null]]];
            } elseif ($isListItem) {
                $points[] = $line;
            } elseif (preg_match('/^\d{1,2}\s*[.)]\s*(.+)$/u', $line, $match) === 1) {
                $points[] = $match[1];
            } else {
                $other[] = $line;
            }
        }

        if ($order === [] && ! $inSermon) {
            return null;
        }

        // Zonder thema staat de tekst of de zondag bovenaan
        $lines = [...$themes, ...$texts, ...$other];

        return [
            'order' => $order,
            'sermon' => $inSermon
                ? ['title' => $lines[0], 'lines' => array_slice($lines, 1), 'points' => $points]
                : null,
        ];
    }

    /**
     * Verdeelt een regel in stukken, waarbij elk herkend Bijbelgedeelte een link krijgt.
     *
     * @return list<array{text: string, url: ?string}>
     */
    private static function linked(string $line): array
    {
        $parts = [];
        $position = 0;

        foreach (LiturgySearch::passages($line) as $passage) {
            if ($passage['start'] > $position) {
                $parts[] = ['text' => mb_substr($line, $position, $passage['start'] - $position), 'url' => null];
            }

            $parts[] = [
                'text' => mb_substr($line, $passage['start'], $passage['length']),
                'url' => self::BIBLE_URL.str_replace(' ', '-', $passage['book'])."/{$passage['chapter']}/#{$passage['verse']}",
            ];
            $position = $passage['start'] + $passage['length'];
        }

        if ($position < mb_strlen($line)) {
            $parts[] = ['text' => mb_substr($line, $position), 'url' => null];
        }

        return $parts;
    }

    /** @return list<array{string, bool}> elke regel, en of die in een lijst stond */
    private static function lines(string $html): array
    {
        $html = (string) preg_replace('/\s+/u', ' ', $html);
        $html = (string) preg_replace('~<li\b[^>]*>~i', "\n\x01", $html);
        $html = (string) preg_replace('~<br\s*/?>|</(?:p|li|div)>~i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        $lines = [];
        $label = '';

        foreach (explode("\n", $text) as $line) {
            $isListItem = str_contains($line, "\x01");
            $line = trim((string) preg_replace('/[\s\x01]+/u', ' ', $line));

            if ($line === '') {
                continue;
            }

            // 'Schriftlezing:' met het gedeelte op de volgende regel
            if (preg_match('/^'.self::LABEL.'\s*:?$/iu', $line) === 1) {
                $label = $line.' ';

                continue;
            }

            $lines[] = [$label.$line, $isListItem];
            $label = '';
        }

        return $lines;
    }
}
