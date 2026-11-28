<?php
declare(strict_types=1);

namespace LotGD2\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<string>
 */
class NamedColorType extends AbstractType
{
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'choices' => [
                'Dark Red' => 'dark-red',
                'Dark Orange' => 'dark-orange',
                'Dark Yellow' => 'dark-yellow',
                'Dark Lime' => 'dark-lime',
                'Dark Green' => 'dark-green',
                'Dark Cyan' => 'dark-cyan',
                'Dark Blue-Cyan' => 'dark-bluecyan',
                'Dark Blue' => 'dark-blue',
                'Dark Purple' => 'dark-purple',
                'Dark Magenta' => 'dark-magenta',
                'Dark White' => 'dark-white',
                'Dark Grey' => 'dark-grey',
                'Dark Black' => 'dark-black',

                'Light Red' => 'light-red',
                'Light Orange' => 'light-orange',
                'Light Yellow' => 'light-yellow',
                'Light Lime' => 'light-lime',
                'Light Green' => 'light-green',
                'Light Cyan' => 'light-cyan',
                'Light Blue-Cyan' => 'light-bluecyan',
                'Light Blue' => 'light-blue',
                'Light Purple' => 'light-purple',
                'Light Magenta' => 'light-magenta',
                'Light White' => 'light-white',
                'Light Grey' => 'light-grey',
                'Light Black' => 'light-black',
            ],
            'choice_attr' => function ($choice): array {
                return ['class' => "bg-$choice"];
            },
            "empty_data" => "light-white",
        ]);
    }
}