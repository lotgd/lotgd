<?php
declare(strict_types=1);

namespace LotGD2\Form\DataObject;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Form\DataMapper\PossibilitiesDataMapper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataMapperInterface;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * @extends AbstractType<Possibilities>
 */
class PossibilitiesType extends AbstractType
{
    /**
     * @inheritDoc
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Add fields for the weight for each of the outcomes, except for the last one.
        for ($i = 0; $i < $options['outcomes'] - 1; $i++) {
            $builder->add('weights_'.$i, NumberType::class, [
                'label' => $options['labels'][$i] ?? 'Occurs in '.($i + 1) .' cases',
                'constraints' => [new NotBlank(), new Range(min: 0)],
            ]);
        }

        // Add field for the total number of weights.
        $builder->add('totalWeights', NumberType::class, [
            'label' => 'Total number of cases',
            'constraints' => [new NotBlank(), new Range(min: 1)],
        ]);

        $builder->setDataMapper(new PossibilitiesDataMapper($options['outcomes']) );
    }

    /**
     * @inheritDoc
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Possibilities::class,
            'labels' => [],
            'empty_data' => fn(FormInterface $form) => new Possibilities(
                $form->getConfig()->getOption('outcomes'),
                array_fill(0, $form->getConfig()->getOption('outcomes') - 1, 0),
            ),
        ]);

        $resolver->define("outcomes")
            ->required()
            ->allowedTypes('int')
            ->allowedValues(fn(int $outcomes) => $outcomes >= 2);
        $resolver->setAllowedTypes('labels', 'array');
    }

    /**
     * @inheritDoc
     */
    public function getBlockPrefix(): string
    {
        return 'possibilities';
    }
}