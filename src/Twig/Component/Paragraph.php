<?php
declare(strict_types=1);

namespace LotGD2\Twig\Component;

use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Paragraph as ParagraphEntity;
use LotGD2\Game\GameLoop;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

#[AsTwigComponent]
class Paragraph
{
    public ParagraphEntity $paragraph;
    public Character $character;
    public ?Scene $scene = null;

    public function __construct(
        private GameLoop $game,
    ) {
        $this->character = $this->game->getCharacter();
    }

    #[ExposeInTemplate]
    public function getColorClasses(): string {
        if ($this->scene === null) {
            return "";
        }

        $classes = [];

        $classes[] = "stage-" . $this->scene->getProperty("stageColor") ?? "";

        return implode(" ", $classes);
    }
}