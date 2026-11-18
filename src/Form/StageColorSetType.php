<?php
declare(strict_types=1);

namespace LotGD2\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<string, string>
 */
class StageColorSetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add("title", NamedColorType::class)
            ->add("stage", NamedColorType::class)
            ->add("highlight", NamedColorType::class)
            ->add("voice", NamedColorType::class)
            ->add("player", NamedColorType::class)
        ;
    }
}