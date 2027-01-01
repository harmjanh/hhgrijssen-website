<?php

namespace Tests\Unit;

use App\Support\LiturgySearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LiturgySearchTest extends TestCase
{
    #[DataProvider('searches')]
    public function test_search(string $query, string $liturgy, bool $expected): void
    {
        $this->assertSame($expected, (new LiturgySearch($query))->matches($liturgy));
    }

    public static function searches(): array
    {
        return [
            'boek' => ['lukas', '<p>Schriftlezing: Lukas 2: 25-38</p>', true],
            'hoofdstuk' => ['Lukas 2', '<p>Schriftlezing Lukas 2 : 1-20 (tekst vv. 15-17)</p>', true],
            'ander hoofdstuk' => ['Lukas 2', '<p>Schriftlezing: Lukas 22: 7-23</p>', false],
            'versnummer is geen hoofdstuk' => ['Lukas 12', '<p>Tekst: Lukas 2: 12</p>', false],
            'met vers' => ['Lukas 2:14', '<p>Tekst: Lukas 2: 14</p>', true],
            'andere spelling' => ['Lucas 2', '<p>Tekst: Lukas 2: 14</p>', true],
            'afkorting in de liturgie' => ['Romeinen 3', '<p>Tekst Rom. 3:21-22</p>', true],
            'afkorting in de zoekopdracht' => ['matt 5', '<p>Schriftlezing: Mattheüs 5: 1-12</p>', true],
            'tweede gedeelte' => ['Mattheüs 5', '<p>Schriftlezing: Genesis 9: 1-7 en Matt. 5: 21-26</p>', true],
            'eerste van twee gedeelten' => ['Genesis 5', '<p>Schriftlezing: Genesis 9: 1-7 en Matt. 5: 21-26</p>', false],
            'nummer aan het boek vast' => ['2 Samuel 9', '<p>Schriftlezing : 2Sam. 9 : 1-13</p>', true],
            'ander nummer' => ['1 Korinthe 8', '<p>Schriftlezing 2 Korinthe 8</p>', false],
            'brief is niet het evangelie' => ['Johannes 2', '<p>Schriftlezing: 1 Johannes 2: 1-6</p>', false],
            'evangelie is niet de brief' => ['1 Johannes 2', '<p>Schriftlezing: Johannes 2: 1 - 12</p>', false],
            'over de hoofdstukgrens' => ['Maleachi 4', '<p>Maleachi 3: 13 - 4: 6</p>', true],
            'meer hoofdstukken' => ['Jesaja 53', '<p>Lezen: Jesaja 52 en 53</p>', true],
            'geen andere boeknaam' => ['Jona 1', '<p>Schriftlezing: Johannes 1</p>', false],
            'gezongen psalm' => ['Psalm 25', '<p>Psalm 25: 6, 7<br>Schriftlezing: Lukas 2</p>', false],
            'gepreekte psalm' => ['Psalm 25', '<p>Psalm 1: 1<br>Schriftlezing: Psalm 25</p>', true],
            'gedeelte op de volgende regel' => ['Psalm 25', '<p>Schriftlezing:</p><p>Psalm 25</p>', true],
            'gewoon woord' => ['zachtmoedig', '<p>Thema: Zachtmoedigheid als vrucht</p>', true],
            'catechismus' => ['Zondag 41', '<p>Zondag 41</p>', true],
            'andere zondag' => ['zondag 4', '<p>Zondag 41</p>', false],
            'geen resultaat' => ['huwelijk', '<p>Psalm 1</p>', false],
            'leeg' => [' ', '<p>Psalm 1</p>', false],
        ];
    }
}
