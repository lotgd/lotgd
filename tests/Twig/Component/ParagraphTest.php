<?php
declare(strict_types=1);

namespace LotGD2\Tests\Twig\Component;

use ErrorException;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Game\GameLoop;
use LotGD2\Twig\Component\Paragraph;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Paragraph::class)]
class ParagraphTest extends TestCase
{
    private function createParagraph(): Paragraph
    {
        $game = $this->createStub(GameLoop::class);
        $game->method('getCharacter')->willReturn($this->createStub(Character::class));

        return new Paragraph($game);
    }

    public function testNoSceneHasNoColorClasses(): void
    {
        $this->assertSame('', $this->createParagraph()->getColorClasses());
    }

    #[TestWith([['stage' => 'red', 'voice' => 'blue', 'highlight' => 'gold', 'player' => 'green'], 'stage-red stage-voice-blue stage-highlight-gold stage-playerVoice-green'])]
    #[TestWith([['voice' => 'blue', 'highlight' => 'gold', 'player' => 'green'], ' stage-voice-blue stage-highlight-gold stage-playerVoice-green'])]
    #[TestWith([['stage' => 'red', 'highlight' => 'gold', 'player' => 'green'], 'stage-red  stage-highlight-gold stage-playerVoice-green'])]
    #[TestWith([['stage' => 'red', 'voice' => 'blue', 'player' => 'green'], 'stage-red stage-voice-blue  stage-playerVoice-green'])]
    #[TestWith([['stage' => 'red', 'voice' => 'blue', 'highlight' => 'gold'], 'stage-red stage-voice-blue stage-highlight-gold '])]
    #[TestWith([[], '   '])]
    #[TestWith([null, '   '])]
    #[TestWith(["blue", '   '])]
    public function testColorClassesWithMissingKeys(mixed $colors, string $expected): void
    {
        $paragraph = $this->createParagraph();
        $scene = $this->createStub(Scene::class);
        $scene->method('getProperty')->willReturn($colors);
        $paragraph->scene = $scene;

        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }, E_WARNING);

        try {
            $this->assertSame($expected, $paragraph->getColorClasses());
        } finally {
            restore_error_handler();
        }
    }
}