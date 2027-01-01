<?php

namespace Tests\Unit;

use App\Support\LiturgyOutline;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LiturgyOutlineTest extends TestCase
{
    /** @param list<string> $order */
    #[DataProvider('liturgies')]
    public function test_it_separates_the_sermon_from_the_order(string $html, array $order, ?array $sermon): void
    {
        $outline = LiturgyOutline::parse($html);

        $this->assertSame($order, array_map(fn (array $line) => implode('', array_column($line['parts'], 'text')), $outline['order']));
        $this->assertSame($sermon, $outline['sermon'] ? array_values($outline['sermon']) : null);
    }

    public static function liturgies(): array
    {
        return [
            'losse alinea\'s met witregels' => [
                '<p>Psalm 48: 6</p><p></p><p>Schriftlezing: Genesis 7:1-16</p><p></p><p>Tekst: Genesis 7:16b En de HEERE sloot achter hem toe</p><p>Thema: De ark gesloten</p><p>1. De HEERE handelt</p><p>2. Buiten staan</p>',
                ['Psalm 48: 6', 'Lezen: Genesis 7:1-16'],
                ['De ark gesloten', ['Genesis 7:16b En de HEERE sloot achter hem toe'], ['De HEERE handelt', 'Buiten staan']],
            ],
            'regeleinden en haakjes' => [
                "<p>Psalm 117: 1&nbsp;<br><br>Tekst Matth. 26: 26<br>Thema: Brood &amp; wijn<br>1)\tMet wie</p>",
                ['Psalm 117: 1'],
                ['Brood & wijn', ['Matth. 26: 26'], ['Met wie']],
            ],
            'genummerde lijst' => [
                '<p>Psalm 2:4</p><p>Thema: Genade</p><ol><li><p>Is verschenen</p></li><li>Aan alle mensen</li></ol>',
                ['Psalm 2:4'],
                ['Genade', [], ['Is verschenen', 'Aan alle mensen']],
            ],
            'zondag zonder thema' => [
                '<p>Psalm 43: 4</p><p>Zondag 40</p><p>Het leven is verkregen</p><ol><li>Van God</li></ol>',
                ['Psalm 43: 4'],
                ['Zondag 40', ['Het leven is verkregen'], ['Van God']],
            ],
            'zonder preek' => ['<p>Psalm 16: 1<br>Schriftgedeelte: Numeri 24</p>', ['Psalm 16: 1', 'Lezen: Numeri 24'], null],
            'psalm na de preek' => ['<p>Thema: Genade</p><p>1. Een</p><p>Psalm 98: 2</p>', ['Psalm 98: 2'], ['Genade', [], ['Een']]],
            'label op een eigen regel' => ['<p>Schriftlezing:</p><p>Psalm 25</p>', ['Lezen: Psalm 25'], null],
        ];
    }

    public function test_it_marks_readings(): void
    {
        $order = LiturgyOutline::parse('<p>Psalm 1<br>Schriftlezing Lukas 2 : 1-20</p>')['order'];

        $this->assertSame([false, true], array_column($order, 'reading'));
    }

    /** @param array<string, string> $expected */
    #[DataProvider('readings')]
    public function test_it_links_readings(string $reading, array $expected): void
    {
        $parts = LiturgyOutline::parse("<p>Schriftlezing: {$reading}</p>")['order'][0]['parts'];
        $links = array_filter(array_column($parts, 'url', 'text'));

        $this->assertSame('Lezen: '.$reading, implode('', array_column($parts, 'text')));
        $this->assertSame($expected, array_map(fn (string $url) => str_replace('https://bijbel-statenvertaling.com/statenvertaling/', '', $url), $links));
    }

    public static function readings(): array
    {
        return [
            'vers' => ['Genesis 7:1-16', ['Genesis 7:1-16' => 'genesis/7/#1']],
            'heel hoofdstuk' => ['Genesis 8', ['Genesis 8' => 'genesis/8/#1']],
            'trema en lang streepje' => ['Mattheüs 26: 17 – 30', ['Mattheüs 26: 17 – 30' => 'mattheus/26/#17']],
            'nummer aan het boek vast' => ['2Sam. 9 : 1-13', ['2Sam. 9 : 1-13' => '2-samuel/9/#1']],
            'over de hoofdstukgrens' => ['Maleachi 3: 13 - 4: 6', ['Maleachi 3: 13 - 4: 6' => 'maleachi/3/#13']],
            'twee gedeelten' => ['Genesis 9: 1-7 en Matt. 5: 21-26', ['Genesis 9: 1-7' => 'genesis/9/#1', 'Matt. 5: 21-26' => 'mattheus/5/#21']],
            'tweede boek met nummer' => ['Lukas 2: 1 en 2 Korinthe 8', ['Lukas 2: 1' => 'lukas/2/#1', '2 Korinthe 8' => '2-korinthe/8/#1']],
            'tekst erachter' => ['Lukas 2 : 1-20 (tekst vv. 15-17)', ['Lukas 2 : 1-20' => 'lukas/2/#1']],
            'één hoofdstuk' => ['Judas 5-7', ['Judas 5-7' => 'judas/1/#5']],
            'onbekend boek' => ['Jesus Sirach 3', []],
        ];
    }

    public function test_sung_psalms_are_not_linked(): void
    {
        $this->assertNull(LiturgyOutline::parse('<p>Psalm 1: 2</p>')['order'][0]['parts'][0]['url']);
    }

    #[DataProvider('unparsed')]
    public function test_it_leaves_empty_and_rich_liturgies_alone(?string $html): void
    {
        $this->assertNull(LiturgyOutline::parse($html));
    }

    public static function unparsed(): array
    {
        return [[null], [''], ['<p></p>'], ['<p>Psalm 1</p><p><a href="/x">Liturgie</a></p>'], ['<table><tr><td>Psalm 1</td></tr></table>']];
    }
}
