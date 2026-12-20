<?php
declare(strict_types=1);

namespace LotGD2\Form\DataObject;

use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\OptionExtensionEvent;
use LotGD2\Game\RewardService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Reward>
 */
class RewardType extends AbstractType
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $choices = [];
        $event = new OptionExtensionEvent($choices);
        $this->dispatcher->dispatch($event, RewardService::FormExtensionEvent);

        $builder->add("name", ChoiceType::class, [
            "choices" => $event->options,
            "empty_data" => "None",
            "label" => "Reward type",
            "required" => false,
        ]);

        $builder->add("amount", IntegerType::class, [
            "label" => "Amount"
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reward::class,
        ]);
    }
}