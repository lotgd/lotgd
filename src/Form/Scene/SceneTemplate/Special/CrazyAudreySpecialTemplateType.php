<?php
declare(strict_types=1);

namespace LotGD2\Form\Scene\SceneTemplate\Special;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Form\DataObject\PossibilitiesType;
use LotGD2\Form\DataObject\RewardType;
use LotGD2\Form\GroupedFormType;
use LotGD2\Form\TabbedType;
use LotGD2\Form\TypeProvidesDefaultDataInterface;
use LotGD2\Game\Handler\HealthHandler;
use LotGD2\Game\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplate;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;

/**
 * @phpstan-import-type CrazyAudreySpecialConfiguration from CrazyAudreySpecialTemplate
 * @implements TypeProvidesDefaultDataInterface<CrazyAudreySpecialConfiguration>
 * @extends AbstractType<CrazyAudreySpecialConfiguration>
 */
class CrazyAudreySpecialTemplateType extends AbstractType implements TypeProvidesDefaultDataInterface
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault("inherit_data", false);
        $resolver->setDefault("help", <<<'TXT'
            This template creates a special event in which the player can meet Crazy Audrey. She offers
            a game, in which three cats (or 3 hedgehogs in a rate case) are hidden in a basket. Depending on the player's
            luck, the player earns a reward. By default, its a salve that adds several turns depending on the
            outcome. If there are 3 hedgehogs, there are 5 salves, if there are 3 equal cats, its 2, if 
            there are 2 equal cats, its 1 portion of salves. If not, the player either loses a turn or
            loses a charm point.
            
            The settings can be adjusted to allow more than just Crazy Audrey's game.
            
            Available variables are costs (int) and color (list of 3 colors that match the outcomes); the latter only 
            available in texts where the game was played.
            TXT
        );
    }

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $defaultData = $this->getDefaultData();

        $builder
            ->add($builder
                ->create("general", GroupedFormType::class, options: [
                    "inherit_data" => true,
                ])
                ->add("winChance", PossibilitiesType::class, [
                    "label" => "Win chance",
                    "outcomes" => 4,
                    "help" => "The chances of winning the different outcomes of the game. Possibilities in this sequence:
                        Jackpot, 3 are the same, 2 are the same, all are different.",
                    "labels" => ["Jackpot", "3 are the same", "2 are the same"],
                ])
                ->add("costs", IntegerType::class, options: [
                    "label" => "Costs",
                    "help" => "The cost of playing Crazy Audrey's game in gold. If set to 0, the game is free.",
                    "constraints" => [
                        new Range(min: 0),
                    ],
                ])
                ->add("colors", TextType::class, options: [
                    "label" => "Colors",
                    "help" => "A comma-separated list of colors that can be used in Crazy Audrey's game.
                        Three get randomly chosen. Must be at least three elements, or the special uses 
                        default value.",
                ])
                ->add("jackpot", CheckboxType::class, options: [
                    "label" => "Jackpot",
                    "required" => false,
                    "help" => "If enabled, the player can win a jackpot if they win the game. The jackpot is drawn from 
                    all gold that every player ever paid for this specific scene.",
                ])
                ->add("jackpotFactor", NumberType::class, options: [
                    "label" => "Jackpot factor",
                    "help" => "The factor by which the jackpot is multiplied. Set to numbers < 1 to reduce the gold that
                    gets paid into the jackpot. If set to numbers > 1, the jackpot will pay out more than players pay in.",
                    "constraints" => [
                        new Positive(),
                    ],
                ])
            )
            ->add($builder
                ->create("rewards", GroupedFormType::class, options: [
                    "required" => false,
                    "inherit_data" => false,
                ])
                ->add("jackpot", RewardType::class, options: [
                ])
                ->add("majorWin", RewardType::class, options: [
                ])
                ->add("minorWin", RewardType::class, options: [
                ])
                ->add("lost", RewardType::class, options: [
                ])
            )
            ->add($builder
                ->create("texts", GroupedFormType::class, options: [
                    "required" => false,
                    "inherit_data" => false,
                ])
                ->add("run", TextareaType::class, options: [
                ])
                ->add("notEnoughGold", TextareaType::class, options: [
                ])
                ->add("jackpot", TextareaType::class, options: [
                ])
                ->add("majorWin", TextareaType::class, options: [
                ])
                ->add("minorWin", TextareaType::class, options: [
                ])
                ->add("lost", TextareaType::class, options: [
                ])
            )
        ;
    }

    /**
     * @return CrazyAudreySpecialConfiguration
     */
    public function getDefaultData(): array
    {
        return [
            "winChance" => new Possibilities(4, [2.63, 8.11, 56.8], totalWeights: 100),
            "colors" => "black,brown,white,naked,orange",
            "costs" => 0,
            "jackpot" => false,
            "jackpotFactor" => 1.0,
            "rewards" => [
                "jackpot" => new Reward(HealthHandler::TurnRewardId, 5),
                "majorWin" => new Reward(HealthHandler::TurnRewardId, 2),
                "minorWin" => new Reward(HealthHandler::TurnRewardId, 1),
                "lost" => new Reward(HealthHandler::TurnRewardId, -1),
            ],
            "texts" => [
                "run" => /* @lang Twig */ <<<'Twig'
                    You run, very quickly, away from this mad woman.
                    Twig,
                "notEnoughGold" => /* @lang Twig */ <<<'Twig'
                    You remember that Crazy Audrey said the game would cost you <l:highlight>{{ costs }} gold</l:highlight>. 
                    You don't have enough gold to play and decide to run, very quickly, away from this mad woman.
                    Twig,
                "jackpot" => /* @lang Twig */ <<<'Twig'
                    Agreeing to Crazy Audrey's preposterous game, she thumps the first basket on the lid.
                    A <l:highlight>hedgehog</l:highlight> peeks its head out.

                    Crazy Audrey then thumps the second basket on the lid, and a <l:highlight>hedgehog</l:highlight>
                    peeks its head out.

                    She thumps the third basket on the lid, and a <l:highlight>hedgehog</l:highlight> hops out and 
                    bounds up to Crazy Audrey's shoulder.

                    <l:voice>Hedgehogs?  HEDGEHOGS??  Hahahahaha, HEDGEHOGS!!!!</l:voice> shouts Crazy Audrey as she 
                    snatches them up and runs screaming in to the forest.
                    You notice that she has dropped <l:highlight>a full BAG</l:highlight> of those wonderful salves.
                    Twig,
                "majorWin" => /* @lang Twig */ <<<'Twig'
                    Agreeing to Crazy Audrey's preposterous game, she thumps the first basket on the lid.
                    A <l:highlight>{{ colors[0] }} cat</l:highlight> peeks its head out.

                    Crazy Audrey then thumps the second basket on the lid, and a <l:highlight>{{ colors[1] }} cat</l:highlight>
                    peeks its head out.

                    She thumps the third basket on the lid, and a <l:highlight>{{ colors[2] }} cat</l:highlight> hops out and 
                    bounds up to Crazy Audrey's shoulder.
                    
                    <l:voice>Argh, you are ALL very bad kittens!</l:voice> shouts Crazy Audrey before hugging her 
                    shoulder kitten and putting it back in the basket.
                    <l:voice>Because my kittens all were alike, I grant you <l:highlight>TWO salves</l:highlight>.</l:voice>
                    
                    You rub the salves on your toes.
                    Twig,
                "minorWin" => /* @lang Twig */ <<<'Twig'
                    Agreeing to Crazy Audrey's preposterous game, she thumps the first basket on the lid.
                    A <l:highlight>{{ colors[0] }} cat</l:highlight> peeks its head out.

                    Crazy Audrey then thumps the second basket on the lid, and a <l:highlight>{{ colors[1] }} cat</l:highlight>
                    peeks its head out.

                    She thumps the third basket on the lid, and a <l:highlight>{{ colors[2] }} cat</l:highlight> hops out and 
                    bounds up to Crazy Audrey's shoulder.
                    
                    <l:voice>Garr, you crazy kittens, what do you know? Why I ought to paint you all different colors!</l:voice>
                    Despite her threatening words, Crazy Audrey pets the kitten on her shoulder before placing it back in 
                    the basket, and giving you your salve, which you rub all over your toes.
                    Twig,
                "lost" => /* @lang Twig */ <<<'Twig'
                    Agreeing to Crazy Audrey's preposterous game, she thumps the first basket on the lid.
                    A <l:highlight>{{ colors[0] }} cat</l:highlight> peeks its head out.

                    Crazy Audrey then thumps the second basket on the lid, and a <l:highlight>{{ colors[1] }} cat</l:highlight>
                    peeks its head out.

                    She thumps the third basket on the lid, and a <l:highlight>{{ colors[2] }} cat</l:highlight> hops out and 
                    bounds up to Crazy Audrey's shoulder.
                    
                    <l:voice>Well done my pretties!</l:voice> shouts Crazy Audrey. Just then her 
                    shoulder-mounted kitten leaps at you. In fending it off, you lose some energy.
                    Finally, it hops back in its basket and all is quiet. Crazy Audrey cackles quietly and looks at you.
                    Twig,
            ]
        ];
    }

    public function getParent(): string
    {
        return TabbedType::class;
    }
}