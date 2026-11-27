<?php
declare(strict_types=1);

namespace LotGD2\Twig\Component;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

#[AsTwigComponent]
class AlertParagraph extends Paragraph
{
    #[ExposeInTemplate]
    public function getColorClasses(): string {
        $parent_classes = parent::getColorClasses();

        $parent_classes .= " stage-alert-{$this->paragraph->color}";

        return $parent_classes;
    }
}
