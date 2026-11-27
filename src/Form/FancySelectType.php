<?php
declare(strict_types=1);

namespace LotGD2\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

/**
 * @extends AbstractType<mixed>
 */
class FancySelectType extends AbstractType
{
    public function getParent(): string
    {
        return ChoiceType::class;
    }
}