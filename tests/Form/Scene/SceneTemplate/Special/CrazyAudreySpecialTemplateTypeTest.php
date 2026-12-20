<?php
declare(strict_types=1);

namespace LotGD2\Tests\Form\Scene\SceneTemplate\Special;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\OptionExtensionEvent;
use LotGD2\Form\DataMapper\PossibilitiesDataMapper;
use LotGD2\Form\DataObject\PossibilitiesType;
use LotGD2\Form\DataObject\RewardType;
use LotGD2\Form\GroupedFormType;
use LotGD2\Form\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplateType;
use LotGD2\Form\TabbedType;
use LotGD2\Game\Handler\HealthHandler;
use LotGD2\Game\RewardService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Validation;

#[CoversClass(CrazyAudreySpecialTemplateType::class)]
#[UsesClass(Possibilities::class)]
#[UsesClass(Reward::class)]
#[UsesClass(OptionExtensionEvent::class)]
#[UsesClass(PossibilitiesType::class)]
#[UsesClass(PossibilitiesDataMapper::class)]
#[UsesClass(RewardType::class)]
#[UsesClass(GroupedFormType::class)]
class CrazyAudreySpecialTemplateTypeTest extends TestCase
{
    private function createFactory(): FormFactoryInterface
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(RewardService::FormExtensionEvent, static function (OptionExtensionEvent $event): void {
            $event->add(HealthHandler::TurnRewardId, "Turns");
        });

        return Forms::createFormFactoryBuilder()
            ->addType(new RewardType($dispatcher))
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();
    }

    public function testOptionsAndParent(): void
    {
        $type = new CrazyAudreySpecialTemplateType();
        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);
        $options = $resolver->resolve();

        self::assertFalse($options["inherit_data"]);
        self::assertStringContainsString("Crazy Audrey", $options["help"]);
        self::assertStringContainsString("costs (int)", $options["help"]);
        self::assertSame(TabbedType::class, $type->getParent());
    }

    public function testDefaultsAreCompleteAndIndependent(): void
    {
        $type = new CrazyAudreySpecialTemplateType();
        $data = $type->getDefaultData();
        self::assertSame(["winChance", "colors", "costs", "jackpot", "jackpotFactor", "rewards", "texts"], array_keys($data));
        self::assertInstanceOf(Possibilities::class, $data["winChance"]);
        self::assertSame(4, $data["winChance"]->outcomes);
        self::assertSame([2.63, 8.11, 56.8], $data["winChance"]->weights);
        self::assertSame(100, $data["winChance"]->totalWeights);
        self::assertEqualsWithDelta(32.46, $data["winChance"]->allWeights[3], 0.00001);
        self::assertSame("black,brown,white,naked,orange", $data["colors"]);
        self::assertSame(0, $data["costs"]);
        self::assertFalse($data["jackpot"]);
        self::assertSame(1.0, $data["jackpotFactor"]);
        self::assertSame(["jackpot", "majorWin", "minorWin", "lost"], array_keys($data["rewards"]));
        foreach (["jackpot" => 5, "majorWin" => 2, "minorWin" => 1, "lost" => -1] as $key => $amount) {
            self::assertInstanceOf(Reward::class, $data["rewards"][$key]);
            self::assertSame(HealthHandler::TurnRewardId, $data["rewards"][$key]->name);
            self::assertSame($amount, $data["rewards"][$key]->amount);
        }
        self::assertSame(["run", "notEnoughGold", "jackpot", "majorWin", "minorWin", "lost"], array_keys($data["texts"]));
        foreach ($data["texts"] as $text) {
            self::assertNotSame("", trim($text));
        }
        self::assertStringContainsString("{{ costs }}", $data["texts"]["notEnoughGold"]);
        foreach (["majorWin", "minorWin", "lost"] as $key) {
            foreach ([0, 1, 2] as $index) {
                self::assertStringContainsString("{{ colors[$index] }}", $data["texts"][$key]);
            }
        }
        $other = $type->getDefaultData();
        self::assertNotSame($data["winChance"], $other["winChance"]);
        self::assertNotSame($data["rewards"]["jackpot"], $other["rewards"]["jackpot"]);
    }

    public function testFieldConfiguration(): void
    {
        $form = $this->createFactory()->create(CrazyAudreySpecialTemplateType::class);
        self::assertSame(["general", "rewards", "texts"], array_keys($form->all()));
        foreach (["general", "rewards", "texts"] as $group) {
            self::assertInstanceOf(GroupedFormType::class, $form->get($group)->getConfig()->getType()->getInnerType());
        }
        self::assertTrue($form->get("general")->getConfig()->getOption("inherit_data"));
        foreach (["rewards", "texts"] as $group) {
            self::assertFalse($form->get($group)->getConfig()->getOption("inherit_data"));
            self::assertFalse($form->get($group)->getConfig()->getOption("required"));
        }
        $fields = [
            "general" => ["winChance" => PossibilitiesType::class, "costs" => IntegerType::class, "colors" => TextType::class, "jackpot" => CheckboxType::class, "jackpotFactor" => NumberType::class],
            "rewards" => array_fill_keys(["jackpot", "majorWin", "minorWin", "lost"], RewardType::class),
            "texts" => array_fill_keys(["run", "notEnoughGold", "jackpot", "majorWin", "minorWin", "lost"], TextareaType::class),
        ];
        foreach ($fields as $group => $children) {
            self::assertSame(array_keys($children), array_keys($form->get($group)->all()));
            foreach ($children as $name => $class) {
                self::assertInstanceOf($class, $form->get($group)->get($name)->getConfig()->getType()->getInnerType());
            }
        }
        self::assertSame(4, $form->get("general")->get("winChance")->getConfig()->getOption("outcomes"));
        self::assertFalse($form->get("general")->get("jackpot")->getConfig()->getOption("required"));
        $costConstraint = $form->get("general")->get("costs")->getConfig()->getOption("constraints")[0];
        self::assertInstanceOf(Range::class, $costConstraint);
        self::assertSame(0, $costConstraint->min);
        self::assertInstanceOf(Positive::class, $form->get("general")->get("jackpotFactor")->getConfig()->getOption("constraints")[0]);
    }

    #[TestWith([0, '1', true])]
    #[TestWith([10, '0.5', true])]
    #[TestWith([-1, '1', false])]
    #[TestWith([1, '0', false])]
    #[TestWith([1, '-0.1', false])]
    public function testSubmissionAndValidation(int $costs, string $factor, bool $valid): void
    {
        $defaults = (new CrazyAudreySpecialTemplateType())->getDefaultData();
        $form = $this->createFactory()->create(CrazyAudreySpecialTemplateType::class, $defaults);
        self::assertSame($defaults["colors"], $form->get("general")->get("colors")->getData());
        self::assertSame($defaults["winChance"], $form->get("general")->get("winChance")->getData());
        $rewards = [];
        foreach (["jackpot" => 5, "majorWin" => 2, "minorWin" => 1, "lost" => -1] as $key => $amount) {
            $rewards[$key] = ["name" => HealthHandler::TurnRewardId, "amount" => $amount];
        }
        $texts = array_fill_keys(["run", "notEnoughGold", "jackpot", "majorWin", "minorWin", "lost"], "Edited text");
        $form->submit([
            "general" => ["winChance" => ["weights_0" => "5", "weights_1" => "10", "weights_2" => "25", "totalWeights" => "100"], "costs" => (string) $costs, "colors" => "red,green,blue", "jackpot" => "1", "jackpotFactor" => $factor],
            "rewards" => $rewards,
            "texts" => $texts,
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertSame($valid, $form->isValid());
        $data = $form->getData();
        self::assertSame($costs, $data["costs"]);
        self::assertTrue($data["jackpot"]);
        self::assertEquals((float) $factor, $data["jackpotFactor"]);
        self::assertSame(4, $data["winChance"]->outcomes);
        self::assertEquals([5, 10, 25], $data["winChance"]->weights);
        self::assertEquals(100, $data["winChance"]->totalWeights);
        self::assertEquals([5, 10, 25, 60], $data["winChance"]->allWeights);
        self::assertSame("red,green,blue", $data["colors"]);
        self::assertSame($texts, $data["texts"]);
        foreach ($rewards as $key => $reward) {
            self::assertSame($reward["name"], $data["rewards"][$key]->name);
            self::assertSame($reward["amount"], $data["rewards"][$key]->amount);
        }
    }

    public function testNegativeWinChanceWeightIsInvalid(): void
    {
        $form = $this->createFactory()->create(CrazyAudreySpecialTemplateType::class, (new CrazyAudreySpecialTemplateType())->getDefaultData());
        $form->submit(["general" => ["winChance" => ["weights_0" => "-1", "weights_1" => "10", "weights_2" => "25", "totalWeights" => "100"]]], false);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get("general")->get("winChance")->get("weights_0")->getErrors());
    }

    public function testBlankGeneralValuesAndUncheckedJackpot(): void
    {
        $form = $this->createFactory()->create(CrazyAudreySpecialTemplateType::class, (new CrazyAudreySpecialTemplateType())->getDefaultData());
        $form->submit(["general" => ["costs" => "", "jackpotFactor" => ""]], false);

        self::assertTrue($form->isSynchronized());
        self::assertTrue($form->isValid());
        self::assertNull($form->getData()["costs"]);
        self::assertNull($form->getData()["jackpotFactor"]);
        self::assertFalse($form->getData()["jackpot"]);
        self::assertSame("black,brown,white,naked,orange", $form->getData()["colors"]);
        self::assertSame([2.63, 8.11, 56.8], $form->getData()["winChance"]->weights);
    }

    public function testUnexposedFieldsAreRejectedAsExtraSubmittedData(): void
    {
        $form = $this->createFactory()->create(CrazyAudreySpecialTemplateType::class, (new CrazyAudreySpecialTemplateType())->getDefaultData());
        $form->submit(["unknown" => "changed"], false);

        self::assertFalse($form->isValid());
        self::assertSame(["unknown" => "changed"], $form->getExtraData());
        self::assertSame("black,brown,white,naked,orange", $form->getData()["colors"]);
    }
}