<?php
declare(strict_types=1);

namespace LotGD2\Tests\Game\Scene\SceneTemplate\Special;

use LotGD2\Entity\Action;
use LotGD2\Entity\ActionGroup;
use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\Stage;
use LotGD2\Entity\Paragraph;
use LotGD2\Form\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplateType;
use LotGD2\Game\Handler\HandlerRegistry;
use LotGD2\Game\Handler\WealthHandler;
use LotGD2\Game\Random\DiceBag;
use LotGD2\Game\Random\DiceBagInterface;
use LotGD2\Game\RewardService;
use LotGD2\Game\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplate;
use LotGD2\Game\Scene\SpecialService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\VarDumper\VarDumper;
use ValueError;

#[CoversClass(CrazyAudreySpecialTemplate::class)]
#[UsesClass(CrazyAudreySpecialTemplateType::class)]
#[UsesClass(Action::class)]
#[UsesClass(ActionGroup::class)]
#[UsesClass(AlertParagraph::class)]
#[UsesClass(Paragraph::class)]
#[UsesClass(Possibilities::class)]
#[UsesClass(Reward::class)]
#[UsesClass(Stage::class)]
#[UsesClass(DiceBag::class)]
class CrazyAudreySpecialTemplateTest extends TestCase
{
    private function makeTemplate(
        array $config = [],
        string $op = '',
        ?DiceBagInterface $dice = null,
        ?SpecialService $special = null,
        ?WealthHandler $wealth = null,
        ?RewardService $rewards = null,
        ?LoggerInterface $logger = null,
    ): array {
        $character = $this->createStub(Character::class);

        $scene = $this->createStub(Scene::class);
        $scene->method(PropertyHook::get('templateConfig'))->willReturn($config);

        $stage = new Stage(owner: $character);
        $stage->actionGroups = [ActionGroup::EMPTY => new ActionGroup(ActionGroup::EMPTY)];
        $stage->paragraphs = [new Paragraph(Stage::SceneText, 'Default text')];
        $stage->scene = $scene;

        $registry = $this->createStub(HandlerRegistry::class);
        $registry->method('get')->willReturn($wealth ?? $this->createStub(WealthHandler::class));

        $template = new CrazyAudreySpecialTemplate(
            $logger ?? $this->createStub(LoggerInterface::class),
            $dice ?? $this->createStub(DiceBagInterface::class),
            $special ?? $this->createStub(SpecialService::class),
            $registry,
            $rewards ?? $this->createStub(RewardService::class),
        );

        $template->setSceneChangeParameter($stage, new Action(parameters: ['op' => $op]), $scene, null);

        return [$template, $stage, $scene, $character];
    }

    public function testConfigurationMergesNestedDefaults(): void
    {
        [$template] = $this->makeTemplate(['costs' => 17, 'texts' => ['run' => 'Leave']]);
        $defaults = (new CrazyAudreySpecialTemplateType())->getDefaultData();
        $config = $template->getConfig();

        $this->assertSame(17, $config['costs']);
        $this->assertSame('Leave', $config['texts']['run']);
        $this->assertSame($defaults['texts']['lost'], $config['texts']['lost']);
        $this->assertEquals($defaults['rewards'], $config['rewards']);
        $this->assertEquals($defaults['winChance'], $config['winChance']);
    }

    #[TestWith([''])]
    #[TestWith(['unknown'])]
    public function testIntroDispatchAddsActionsAndContext(string $op): void
    {
        $wealth = $this->createStub(WealthHandler::class);
        $wealth->method('getGold')->willReturn(42);

        [$template, $stage] = $this->makeTemplate(['costs' => 7], $op, wealth: $wealth);

        $stage->paragraphs = [new Paragraph(Stage::SceneText, 'Intro', ['existing' => true])];
        $template->onSceneChange();

        $group = $stage->actionGroups[ActionGroup::EMPTY];

        $play = $group->getActionByReference(CrazyAudreySpecialTemplate::ActionPlay);
        $run = $group->getActionByReference(CrazyAudreySpecialTemplate::ActionRun);

        $this->assertCount(2, $group->actions);
        $this->assertSame('Play', $play->title);
        $this->assertSame('play', $play->getParameter('op'));
        $this->assertSame('Run', $run->title);
        $this->assertSame('run', $run->getParameter('op'));
        $this->assertSame(['existing' => true, 'costs' => 7, 'jackpot' => 42], $stage->paragraphs[Stage::SceneText]->context);
    }

    public function testIntroWithoutSceneTextStillAddsActions(): void
    {
        $wealthHandler = $this->createMock(WealthHandler::class);

        [$template, $stage, $scene] = $this->makeTemplate(
            config: ["costs" => 7],
            wealth: $wealthHandler,
        );

        $wealthHandler
            ->expects($this->once())
            ->method("getGold")
            ->with($scene)
            ->willReturn(100);

        $template->introAction();

        $this->assertCount(2, $stage->actionGroups[ActionGroup::EMPTY]->actions);
        $this->assertSame(['costs' => 7, 'jackpot' => 100], $stage->paragraphs[Stage::SceneText]->context);
    }

    public function testIntroRequiresEmptyActionGroup(): void
    {
        [$template, $stage] = $this->makeTemplate();
        $stage->actionGroups = [];
        $this->expectException(ValueError::class);
        $template->introAction();
    }

    #[TestWith(['run', 'run', 'Run away'])]
    #[TestWith(['', 'notEnoughGold', 'Too poor'])]
    #[TestWith(['', 'missing', 'There is no text.'])]
    public function testRunRestoresActionsAndReplacesParagraphs(string $op, string $textId, string $expected): void
    {
        $special = $this->createMock(SpecialService::class);

        [$template, $stage] = $this->makeTemplate(['texts' => ['run' => 'Run away', 'notEnoughGold' => 'Too poor']], $op, special: $special);

        $stage->paragraphs = [new Paragraph('old', 'Old')];

        $special->expects($this->once())->method('restoreOriginalActions')->with($stage);

        if ($op === 'run') {
            $template->onSceneChange();
        } else {
            $template->runAction($textId);
        }

        $this->assertCount(1, $stage->paragraphs);
        $this->assertSame($expected, $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphRun]->text);
    }

    public function testInsufficientGoldRestoresTwiceWithoutRolling(): void
    {
        $special = $this->createMock(SpecialService::class);

        $dice = $this->createMock(DiceBagInterface::class);
        $dice->expects($this->never())->method('evaluatePossibilities');

        $wealth = $this->createMock(WealthHandler::class);
        $wealth->method('getGold')->willReturn(9);
        $wealth->expects($this->never())->method('addGold');

        [$template, $stage] = $this->makeTemplate(['costs' => 10, 'texts' => ['notEnoughGold' => 'Too poor']], 'play', $dice, $special, $wealth);

        $special->expects($this->exactly(2))->method('restoreOriginalActions')->with($stage);

        $template->onSceneChange();

        $this->assertSame('Too poor', $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphRun]->text);
        $this->assertSame([], $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphRun]->context);
    }

    #[TestWith([[]])]
    #[TestWith([[true, false, false]])]
    #[TestWith([[true, false, false, false, false]])]
    public function testInvalidRollReportsErrorAfterCharging(array $result): void
    {
        $dice = $this->createStub(DiceBagInterface::class);
        $dice->method('evaluatePossibilities')->willReturn($result);

        $special = $this->createMock(SpecialService::class);

        $wealth = $this->createMock(WealthHandler::class);
        $wealth->method('getGold')->willReturn(10);

        [$template, $stage, $scene, $character] = $this->makeTemplate(['costs' => 5, 'jackpotFactor' => 0.5], 'play', $dice, $special, $wealth);

        $transfers = [];

        $wealth->expects($this->exactly(2))->method('addGold')->willReturnCallback(function ($entity, $amount) use (&$transfers, $wealth) {
            $transfers[] = [$entity, $amount];
            return $wealth;
        });

        $special->expects($this->once())->method('restoreOriginalActions')->with($stage);
        $special->expects($this->once())->method('errorReturn')->with($stage, 'Win chance returned an unexpected number of chance results', ['chance' => $result]);

        $template->onSceneChange();

        $this->assertSame([[$character, -5], [$scene, 2]], $transfers);
    }

    #[TestWith([[true, false, false, false], 'jackpot', 1, ['red', 'red', 'red']])]
    #[TestWith([[false, true, false, false], 'majorWin', 1, ['red', 'red', 'red']])]
    #[TestWith([[false, false, true, false], 'minorWin', 2, ['red', 'red', 'blue']])]
    #[TestWith([[false, false, false, true], 'lost', 3, ['red', 'blue', 'green']])]
    #[TestWith([[false, false, false, false], 'lost', 3, ['red', 'blue', 'green']])]
    #[TestWith([[true, true, true, true], 'jackpot', 1, ['red', 'red', 'red']])]
    public function testOutcomesSelectColorsTextAndReward(array $roll, string $field, int $picks, array $colors): void
    {
        $reward = new Reward('test', 3);

        $alert = new AlertParagraph('reward', 'Reward');

        $dice = $this->createMock(DiceBagInterface::class);
        $dice->method('evaluatePossibilities')->willReturn($roll);
        $dice->expects($this->once())->method('pick')->with(['red', 'blue', 'green'], $picks)->willReturn(array_slice(['red', 'blue', 'green'], 0, $picks));

        $rewards = $this->createMock(RewardService::class);

        $wealth = $this->createStub(WealthHandler::class);
        $wealth->method('getGold')->willReturn(23);

        [$template, $stage, , $character] = $this->makeTemplate(['colors' => 'red,blue,green', 'rewards' => [$field => $reward], 'texts' => [$field => 'Result']], 'play', $dice, wealth: $wealth, rewards: $rewards);

        $rewards->expects($this->once())->method('claim')->with($character, $reward)->willReturn($alert);

        $template->onSceneChange();

        $paragraph = $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphPlay];
        $this->assertSame('Result', $paragraph->text);
        $this->assertSame(['costs' => 0, 'jackpot' => 23, 'colors' => $colors], $paragraph->context);
        $this->assertSame($alert, $stage->paragraphs['reward']);
    }

    #[TestWith(['', ['black', 'white', 'orange']])]
    #[TestWith(['red,blue', ['black', 'white', 'orange']])]
    #[TestWith(['red, blue,green', ['red', ' blue', 'green']])]
    public function testColorFallbackAndWhitespace(string $configured, array $expected): void
    {
        $dice = $this->createMock(DiceBagInterface::class);
        $dice->method('evaluatePossibilities')->willReturn([false, false, false, true]);
        $dice->expects($this->once())->method('pick')->with($expected, 3)->willReturn($expected);

        [$template, $stage] = $this->makeTemplate(['colors' => $configured], dice: $dice);

        $template->playAction();

        $this->assertSame($expected, $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphPlay]->context['colors']);
        $this->assertCount(1, $stage->paragraphs);
    }

    public function testPaidJackpotIncludesContributionAndBothAlerts(): void
    {
        $dice = $this->createStub(DiceBagInterface::class);
        $dice->method('evaluatePossibilities')->willReturn([true, false, false, false]);
        $dice->method('pick')->willReturn(['black']);

        $wealth = $this->createMock(WealthHandler::class);

        $rewards = $this->createStub(RewardService::class);
        $rewardAlert = new AlertParagraph('reward', 'Reward');
        $rewards->method('claim')->willReturn($rewardAlert);

        [$template, $stage, $scene, $character] = $this->makeTemplate(
            ['costs' => 5, 'jackpotFactor' => 0.5, 'jackpot' => true],
            dice: $dice, wealth: $wealth, rewards: $rewards,
        );

        $characterGold = 5;
        $sceneGold = 10;

        $wealth->method('getGold')->willReturnCallback(static function ($entity) use ($character, &$characterGold, &$sceneGold) {
            return $entity === $character ? $characterGold : $sceneGold;
        });

        $transfers = [];

        $wealth->expects($this->exactly(3))->method('addGold')->willReturnCallback(
            static function ($entity, $amount) use ($character, &$characterGold, &$sceneGold, &$transfers, $wealth) {
                $transfers[] = [$entity, $amount];
                if ($entity === $character) {
                    $characterGold += $amount;
                } else {
                    $sceneGold += $amount;
                }
                return $wealth;
            }
        );

        $wealth->expects($this->once())->method('setGold')->with($scene, 0);

        $template->playAction();

        $this->assertSame([[$character, -5], [$scene, 2], [$character, 12]], $transfers);
        $this->assertSame(12, $characterGold);
        $this->assertSame(12, $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphPlay]->context['jackpot']);
        $this->assertSame([CrazyAudreySpecialTemplate::ParagraphPlay, CrazyAudreySpecialTemplate::ParagraphJackpotAlert, 'reward'], array_keys($stage->paragraphs));
        $this->assertSame($rewardAlert, $stage->paragraphs['reward']);
    }

    #[TestWith([true, 20, true])]
    #[TestWith([true, 0, false])]
    #[TestWith([false, 20, false])]
    public function testJackpotPayoutDependsOnSettingAndPositiveBalance(bool $enabled, int $balance, bool $paid): void
    {
        $dice = $this->createStub(DiceBagInterface::class);
        $dice->method('evaluatePossibilities')->willReturn([true, false, false, false]);
        $dice->method('pick')->willReturn(['black']);

        $wealth = $this->createMock(WealthHandler::class);
        $wealth->method('getGold')->willReturn($balance);

        [$template, $stage, $scene, $character] = $this->makeTemplate(['jackpot' => $enabled], dice: $dice, wealth: $wealth);

        $wealth->expects($paid ? $this->once() : $this->never())->method('addGold')->with($character, $balance);
        $wealth->expects($paid ? $this->once() : $this->never())->method('setGold')->with($scene, 0);

        $template->playAction();

        $this->assertSame($balance, $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphPlay]->context['jackpot']);
        $this->assertSame($paid, isset($stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphJackpotAlert]));

        if ($paid) {
            $this->assertSame(['value' => $balance], $stage->paragraphs[CrazyAudreySpecialTemplate::ParagraphJackpotAlert]->context);
        }
    }
}