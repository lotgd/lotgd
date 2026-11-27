<?php
declare(strict_types=1);

namespace LotGD2\Tests\Twig;

use LotGD2\Game\Stage\ContextManager;
use LotGD2\Twig\ParseRuntime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(ParseRuntime::class)]
class ParseRuntimeTest extends TestCase
{
    private function createParseRuntime(
        ?LoggerInterface $logger = null,
        ?ContextManager $contextManager = null,
    ): ParseRuntime {
        return new ParseRuntime(
            $logger ?? $this->createStub(LoggerInterface::class),
            $contextManager ?? $this->createStub(ContextManager::class),
        );
    }

    public function testOnlyAllowedElementsPassThrough(): void
    {
        $runtime = $this->createParseRuntime();
        $input = '<div><span>Before</span><p>Paragraph with <span>span</span>, <b>bold</b>, <i>italic</i>, <a href="https://example.com">link</a>, <script>alert("xss")</script>, <l:voice>voice</l:voice>, <l:highlight>highlight</l:highlight>, <l:act>act</l:act>, and <l:quote>quote</l:quote>.</p></div>';
        $expected = 'Before<p>Paragraph with span, bold, italic, link, alert("xss"), “<l:voice>voice</l:voice>”, <l:highlight>highlight</l:highlight>, <l:act>act</l:act>, and ‘<l:quote>quote</l:quote>’.</p>';

        $this->assertSame($expected, $runtime->parsePart($input, []));
    }

    #[TestWith(['<l:voice>Hello world</l:voice>', '“<l:voice>Hello world</l:voice>”'])]
    #[TestWith(['<l:voice player>Hello player</l:voice>', '“<l:voice player="">Hello player</l:voice>”'])]
    #[TestWith(['<l:voice player="user1">Hello player</l:voice>', '“<l:voice player="user1">Hello player</l:voice>”'])]
    #[TestWith(['<l:voice class="speech" id="v1" style="color:red;" player>Hello world</l:voice>', '“<l:voice player="">Hello world</l:voice>”'])]
    #[TestWith(['<l:voice class="speech" id="v1">Hello world</l:voice>', '“<l:voice>Hello world</l:voice>”'])]
    public function testVoiceFormattingAndAttributes(string $input, string $expected): void
    {
        $runtime = $this->createParseRuntime();
        $this->assertSame($expected, $runtime->parsePart($input, []));
    }

    #[TestWith(['<l:quote type="double">Double quoted text</l:quote>', '“<l:quote type="double">Double quoted text</l:quote>”'])]
    #[TestWith(['<l:quote type="single">Single quoted text</l:quote>', '‘<l:quote type="single">Single quoted text</l:quote>’'])]
    #[TestWith(['<l:quote>Default quoted text</l:quote>', '‘<l:quote>Default quoted text</l:quote>’'])]
    #[TestWith(['<l:quote type="double" class="quoted" id="q1">Double quoted text</l:quote>', '“<l:quote type="double">Double quoted text</l:quote>”'])]
    #[TestWith(['<l:quote type="single" class="quoted" id="q2">Single quoted text</l:quote>', '‘<l:quote type="single">Single quoted text</l:quote>’'])]
    public function testQuoteFormattingAndAttributes(string $input, string $expected): void
    {
        $runtime = $this->createParseRuntime();
        $this->assertSame($expected, $runtime->parsePart($input, []));
    }

    #[TestWith(['<p class="intro" id="first-p" style="margin: 0;">Paragraph text</p>', '<p>Paragraph text</p>'])]
    #[TestWith(['<l:highlight class="highlight" color="yellow" id="hl1">Highlighted text</l:highlight>', '<l:highlight>Highlighted text</l:highlight>'])]
    #[TestWith(['<l:act class="action" type="dance" id="act1">Takes a bow</l:act>', '<l:act>Takes a bow</l:act>'])]
    public function testOtherElementsMustNotHaveAttributes(string $input, string $expected): void
    {
        $runtime = $this->createParseRuntime();
        $this->assertSame($expected, $runtime->parsePart($input, []));
    }

    public function testComplexMixedFormatting(): void
    {
        $runtime = $this->createParseRuntime();
        $input = '<p class="lead">The elder <l:act style="italic">smiles warmly</l:act> and says: <l:voice player class="bold">Welcome, traveler! Heed this: <l:quote type="double" foo="bar">The dragon sleeps near the <l:highlight class="hl">volcano</l:highlight>.</l:quote></l:voice></p>';
        $expected = '<p>The elder <l:act>smiles warmly</l:act> and says: “<l:voice player="">Welcome, traveler! Heed this: “<l:quote type="double">The dragon sleeps near the <l:highlight>volcano</l:highlight>.</l:quote>”</l:voice>”</p>';

        $this->assertSame($expected, $runtime->parsePart($input, []));
    }
}
