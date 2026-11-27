<?php
declare(strict_types=1);

namespace LotGD2\Twig\Component;

use LotGD2\Entity\AlertParagraph as AlertParagraphEntity;
use LotGD2\Entity\Paragraph as ParagraphEntity;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

#[AsTwigComponent]
class AlertParagraph extends Paragraph
{
    /** @var AlertParagraphEntity */
    public ParagraphEntity $paragraph;

    #[ExposeInTemplate]
    public function getColorClasses(): string {
        $parent_classes = parent::getColorClasses();

        $parent_classes .= " stage-alert-{$this->paragraph->color}";

        return $parent_classes;
    }
}
