<?php
declare(strict_types=1);

namespace LotGD2\Tests\Form\DataObject;

use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\OptionExtensionEvent;
use LotGD2\Form\DataObject\RewardType;
use LotGD2\Game\RewardService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[CoversClass(RewardType::class)]
#[UsesClass(OptionExtensionEvent::class)]
class RewardTypeTest extends TestCase
{
    private function createRewardType(): RewardType
    {
        return new RewardType($this->createStub(EventDispatcherInterface::class));
    }

    public function testDataClass(): void
    {
        $resolver = new OptionsResolver();
        $this->createRewardType()->configureOptions($resolver);

        $this->assertSame(Reward::class, $resolver->resolve()["data_class"]);
    }

    public function testFormFields(): void
    {
        $builder = Forms::createFormFactory()->createBuilder();
        $this->createRewardType()->buildForm($builder, []);
        $form = $builder->getForm();

        $this->assertSame(["name", "amount"], array_keys($form->all()));
        $name = $form->get("name")->getConfig();
        $this->assertInstanceOf(ChoiceType::class, $name->getType()->getInnerType());
        $this->assertSame([], $name->getOption("choices"));
        $this->assertSame("None", $name->getOption("empty_data"));
        $this->assertSame("Reward type", $name->getOption("label"));
        $amount = $form->get("amount")->getConfig();
        $this->assertInstanceOf(IntegerType::class, $amount->getType()->getInnerType());
        $this->assertSame("Amount", $amount->getOption("label"));
    }

    public function testFormTypeCanBeRegistered(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addType($this->createRewardType())
            ->getFormFactory();

        $this->assertSame(Reward::class, $factory->create(RewardType::class)->getConfig()->getDataClass());
    }

    public function testChoicesCanBeExtendedByEventListeners(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(RewardService::FormExtensionEvent, static function (OptionExtensionEvent $event): void {
            $event->add("gold", "Gold");
        });
        $builder = Forms::createFormFactory()->createBuilder();
        (new RewardType($dispatcher))->buildForm($builder, []);

        $this->assertSame(["Gold" => "gold"], $builder->getForm()->get("name")->getConfig()->getOption("choices"));
    }
}