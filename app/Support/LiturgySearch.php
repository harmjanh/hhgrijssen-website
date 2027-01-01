<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Zoekt in de liturgie van een dienst. 'Lukas 2' vindt ook 'Luc. 2: 1-20', maar niet 'Lukas 22'.
 * Een zoekopdracht zonder bijbelboek zoeken we als gewone tekst.
 */
class LiturgySearch
{
    // Boeken waar altijd een nummer voor staat; bij Johannes maakt het nummer het verschil
    private const NUMBERED = [
        'samuel' => ['samuel', 'sam'],
        'koningen' => ['koningen', 'kon'],
        'kronieken' => ['kronieken', 'kron'],
        'korinthe' => ['korinthiers', 'korintiers', 'korinthe', 'korinte', 'kor'],
        'thessalonicenzen' => ['thessalonicenzen', 'tessalonicenzen', 'thess', 'tess'],
        'timotheus' => ['timotheus', 'timoteus', 'tim'],
        'petrus' => ['petrus', 'petr', 'pet'],
        'johannes' => ['johannes', 'joh'],
    ];

    private const BOOKS = [
        'genesis' => ['genesis', 'gen'],
        'exodus' => ['exodus', 'ex'],
        'leviticus' => ['leviticus', 'lev'],
        'numeri' => ['numeri', 'num'],
        'deuteronomium' => ['deuteronomium', 'deut'],
        'jozua' => ['jozua', 'joz'],
        'richteren' => ['richteren', 'rechters', 'richt'],
        'ruth' => ['ruth'],
        'ezra' => ['ezra'],
        'nehemia' => ['nehemia', 'neh'],
        'esther' => ['esther', 'ester', 'esth'],
        'job' => ['job'],
        'psalmen' => ['psalmen', 'psalm', 'psam', 'ps'],
        'spreuken' => ['spreuken', 'spr'],
        'prediker' => ['prediker', 'pred'],
        'hooglied' => ['hooglied', 'hoogl'],
        'jesaja' => ['jesaja', 'jes'],
        'jeremia' => ['jeremia', 'jer'],
        'klaagliederen' => ['klaagliederen', 'klaagl'],
        'ezechiel' => ['ezechiel', 'ezech', 'ez'],
        'daniel' => ['daniel', 'dan'],
        'hosea' => ['hosea', 'hos'],
        'joel' => ['joel'],
        'amos' => ['amos', 'am'],
        'obadja' => ['obadja', 'ob'],
        'jona' => ['jona'],
        'micha' => ['micha', 'mi'],
        'nahum' => ['nahum', 'nah'],
        'habakuk' => ['habakuk', 'hab'],
        'zefanja' => ['zefanja', 'sefanja', 'zef'],
        'haggai' => ['haggai', 'hag'],
        'zacharia' => ['zacharia', 'zach'],
        'maleachi' => ['maleachi', 'mal'],
        'mattheus' => ['mattheus', 'matteus', 'matheus', 'matth', 'matt', 'mat'],
        'markus' => ['markus', 'marcus', 'mark', 'marc', 'mar'],
        'lukas' => ['lukas', 'lucas', 'luk', 'luc'],
        'johannes' => ['johannes', 'joh'],
        'handelingen' => ['handelingen', 'hand'],
        'romeinen' => ['romeinen', 'rom'],
        'galaten' => ['galaten', 'gal'],
        'efeze' => ['efeziers', 'efeze', 'ef'],
        'filippenzen' => ['filippenzen', 'filipp', 'fil'],
        'kolossenzen' => ['kolossenzen', 'kolosse', 'kol'],
        'titus' => ['titus', 'tit'],
        'filemon' => ['filemon', 'filem'],
        'hebreeen' => ['hebreeen', 'hebr', 'heb'],
        'jakobus' => ['jakobus', 'jacobus', 'jak', 'jac'],
        'judas' => ['judas', 'jud'],
        'openbaring' => ['openbaringen', 'openbaring', 'openb', 'op'],
    ];

    private const SINGLE_CHAPTER = ['obadja', 'filemon', '2 johannes', '3 johannes', 'judas'];

    /** Regel met het gedeelte waaruit gelezen of gepreekt wordt */
    private const READING = '/lezing|lezen|gedeelte|tekst|thema/';

    private readonly string $query;

    private readonly ?string $book;

    private readonly ?int $chapter;

    public function __construct(string $query)
    {
        $this->query = trim(self::normalize($query));

        // Een eventueel vers negeren we: we zoeken op hoofdstuk
        $found = preg_match('/^'.self::bookPattern().'\h*(?<chapter>\d{1,3})?(?:\h*:.*)?$/', $this->query, $match) === 1;
        $this->book = $found ? self::bookKey($match) : null;
        $this->chapter = $this->book && ($match['chapter'] ?? '') !== '' ? (int) $match['chapter'] : null;
    }

    public function matches(?string $liturgy): bool
    {
        $text = self::plainText((string) $liturgy);

        if ($this->query === '' || $text === '') {
            return false;
        }

        return $this->book ? $this->matchesReference($text) : $this->matchesText($text);
    }

    private function matchesText(string $text): bool
    {
        $words = fn (string $value) => trim((string) preg_replace('/[^a-z0-9]+/', ' ', $value));
        $query = $words($this->query);

        // 'Zondag 4' is niet 'Zondag 41', maar 'zachtmoedig' vindt wel 'zachtmoedigheid'
        return $query !== '' && preg_match('/(?<![a-z0-9])'.$query.'(?!\d)/', $words($text)) === 1;
    }

    private function matchesReference(string $text): bool
    {
        foreach (explode("\n", $text) as $line) {
            // Psalmen worden in elke dienst gezongen; we zoeken de psalm waarover gepreekt is
            if ($this->book === 'psalmen' && preg_match(self::READING, $line) !== 1) {
                continue;
            }

            foreach (self::references($line) as [$book, $chapters]) {
                if ($book === $this->book && ($this->chapter === null || in_array($this->chapter, $chapters, true))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, array{0: string, 1: int[]}>
     */
    private static function references(string $line): array
    {
        $pattern = '/'.self::bookPattern().'\h*:?\h*(?<chapter>\d{1,3})'
            // Maleachi 3: 13 - 4: 6
            .'(?:\h*:\h*\d+[a-z]?\h*-\h*(?<until>\d{1,3})\h*:'
            // Jesaja 52-53, of Jesaja 52 en 53
            .'|\h*-\h*(?<range>\d{1,3})(?!\d|\h*:)|\h*(?:en|,)\h*(?<and>\d{1,3})(?!\d|\h*:|\h*[a-z]))?/';

        preg_match_all($pattern, $line, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $references = [];

        foreach ($matches as $match) {
            $first = (int) $match['chapter'];
            $last = (int) ($match['until'] ?? $match['range'] ?? $first);
            $chapters = $last > $first && $last <= 150 ? range($first, $last) : [$first];

            if (isset($match['and'])) {
                $chapters[] = (int) $match['and'];
            }

            if ($book = self::bookKey($match)) {
                $references[] = [$book, $chapters];
            }
        }

        return $references;
    }

    /**
     * Bijbelgedeelten in een regel, met de plaats in de oorspronkelijke tekst. 'Genesis 7: 1-16'
     * geeft boek 'genesis', hoofdstuk 7 en vers 1.
     *
     * @return list<array{start: int, length: int, book: string, chapter: int, verse: int}>
     */
    public static function passages(string $line): array
    {
        // Teken voor teken, zodat de plaatsen gelijk blijven aan die in de oorspronkelijke tekst
        $text = implode('', array_map(function (string $char) {
            $normalized = self::normalize($char);

            return strlen($normalized) === 1 ? $normalized : '?';
        }, mb_str_split($line)));

        // Vervolg zoals '-16', ', 20' of '- 4: 6', maar niet de '2' van 'en 2 Korinthe 3'
        $numbered = implode('|', array_merge(...array_values(self::NUMBERED)));
        $more = '(?:\h*(?:-|,|en)\h*(?![123]e?\h*(?:'.$numbered.')(?![a-z]))\d{1,3}[a-z]?(?![a-z\d])(?:\h*:\h*\d{1,3}[a-z]?(?![a-z\d]))?)*';
        $pattern = '/'.self::bookPattern().'\h*:?\h*(?<chapter>\d{1,3})(?!\d)(?:\h*:\h*(?<verse>\d{1,3})[a-z]?(?![a-z\d]))?'.$more.'/';

        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        $passages = [];

        foreach ($matches as $match) {
            [$found, $start] = $match[0];
            $match = array_map(fn (array $group) => $group[0], $match);
            $book = self::bookKey($match);
            $chapter = (int) $match['chapter'];
            $verse = $match['verse'] === null ? null : (int) $match['verse'];

            // 'Judas 5' is vers 5, want Judas heeft maar één hoofdstuk
            if ($verse === null && in_array($book, self::SINGLE_CHAPTER, true)) {
                [$chapter, $verse] = [1, $chapter];
            }

            if ($book && $chapter > 0) {
                $passages[] = ['start' => $start, 'length' => strlen($found), 'book' => $book, 'chapter' => $chapter, 'verse' => $verse ?: 1];
            }
        }

        return $passages;
    }

    private static function bookPattern(): string
    {
        $names = fn (array $books) => implode('|', array_merge(...array_values($books)));

        return '(?<![a-z0-9])(?:(?<number>[123])e?\h*(?<numbered>'.$names(self::NUMBERED).')|(?<name>'.$names(self::BOOKS).'))(?![a-z])\.?';
    }

    private static function bookKey(array $match): ?string
    {
        $numbered = ($match['numbered'] ?? '') !== '';

        foreach ($numbered ? self::NUMBERED : self::BOOKS as $key => $names) {
            if (in_array($match[$numbered ? 'numbered' : 'name'] ?? null, $names, true)) {
                return $numbered ? "{$match['number']} {$key}" : $key;
            }
        }

        return null;
    }

    private static function plainText(string $html): string
    {
        $text = strip_tags((string) preg_replace('~<br\s*/?>|</(?:p|li|h\d|div)>~i', "\n", $html));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);
        // Per regel, want Str::ascii haalt regeleinden weg
        $text = implode("\n", array_map(self::normalize(...), preg_split('/\R/', $text)));

        // 'Schriftlezing:' met het gedeelte op de volgende regel
        return trim((string) preg_replace('/^([^\n\d]*(?:lezing|lezen|gedeelte|tekst)\h*:?)\h*\n+/m', '$1 ', $text));
    }

    private static function normalize(string $text): string
    {
        return strtolower(Str::ascii(str_replace("\u{00A0}", ' ', $text)));
    }
}
