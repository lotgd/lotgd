<?php
declare(strict_types=1);

namespace LotGD2\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LotGD2\Entity\DataObject\Chance;
use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Form\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplateType;
use LotGD2\Game\Handler\HealthHandler;
use LotGD2\Game\Handler\WealthHandler;
use LotGD2\Game\Scene\SceneTemplate\Special\CrazyAudreySpecialTemplate;
use LotGD2\Game\Scene\SceneTemplate\Special\StumbleSpecialTemplate;
use LotGD2\Game\Scene\SceneTemplate\SpecialTemplate;

class SpecialSceneFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $scenes = [
            "stumbleBearTrap" => new Scene(
                title: "You stumbled! - Bear Trap",
                description: /* @lang twig */ <<<'Twig'
                    You are striving through the forest, only a tiny bit less careful than usually. And - of course! - 
                    you step in a bear trap. You can free yourself, but the wound is deep.
                    Twig,
                templateClass: StumbleSpecialTemplate::class,
                templateConfig: [
                    "damageChance" => new Chance(100, 100),
                    "minDamage" => "character.level*2",
                    "maxDamage" => "character.level*5",
                    "playerCanDie" => true,
                ],
                tags: [SpecialTemplate::SceneTag]
            ),
            "stumbleFall" => new Scene(
                title: "You stumbled! - Manure",
                description: /* @lang twig */ <<<'Twig'
                    What a bad luck! You slip on something and hurt yourself as you fall.
                    You notice a smell like manure. Horse manure!
                    Twig,
                templateClass: StumbleSpecialTemplate::class,
                templateConfig: [
                    "damageChance" => new Chance(100, 100),
                    "minDamage" => "character.level*1",
                    "maxDamage" => "character.level*2",
                    "playerCanDie" => false,
                ],
                tags: [SpecialTemplate::SceneTag],
            ),
            "stumbleOldMan" => new Scene(
                title: "You stumbled! - Old Man",
                description: /* @lang twig */ <<<'Twig'
                    {% if somethingHappened %}
                        An old man hits you violently with a cane, giggles, and runs away.
                    {% else %}
                        An old man tries to hit you with his cane, but he misses.
                        He... grunts disappointed and runs away.
                    {% endif %}
                    Twig,
                templateClass: StumbleSpecialTemplate::class,
                templateConfig: [
                    "damageChance" => new Chance(50, 100),
                    "minDamage" => "character.level",
                    "maxDamage" => "character.level*3",
                    "playerCanDie" => true,
                ],
                tags: [SpecialTemplate::SceneTag],
            ),
            "crazyAudrey" => new Scene(
                title: "Crazy Audrey",
                description: /* @lang twig */ <<<'TWIG'
                    You stumble across a clearing that is oddly quiet. To one side are three baskets, tightly lidded. 
                    Finding this curious, you cautiously approach them when you hear the faint mew of a kitten. You reach 
                    for the lid of the first basket when out of no where, Crazy Audrey appears, ranting feverishly about 
                    colored kittens, and pulls the baskets to her. Taken somewhat aback, you decide you had best 
                    question her about these kittens.   
                    
                    <l:voice player>Tell me, good woman,</l:voice> you begin…
                    
                    <l:voice>GOOD GOOD good good goodgoodgoodgoodgood...</l:voice> Audrey begins to repeat. Unflustered,
                    you persist.
                    
                    <l:voice player>What are these kittens you speak of?</l:voice>
                    
                    Amazingly, Crazy Audrey suddenly grows quiet and begins to speak in a regal accent both melodious and soft.
                    
                    <l:voice>Of these baskets, have I three, <br>
                    Four kittens inside each there do be. <br><br>      
                    Minds of their own, do they have, <br>
                    Should two alike emerge, you'll get this salve. <br><br>
                    Energy it gives, to fight your foes, <br>
                    Merely rub it 'tween your toes. <br><br>
                    Should no two alike show their head,<br>
                    Earlier today, you'll see your bed. <br><br>
                    That then is my proposition,<br>
                    Shall thou take it, or from me run?</l:voice>
                    
                    Will you play her game?
                    TWIG,
                templateClass: CrazyAudreySpecialTemplate::class,
                templateConfig: new CrazyAudreySpecialTemplateType()->getDefaultData(),
                tags: [SpecialTemplate::SceneTag],
                properties: [
                    "colors" => [
                        "title" => "light-magenta",
                        "stage" => "dark-magenta",
                        "highlight" => "light-magenta",
                        "voice" => "light-magenta",
                        "player" => "light-cyan",
                    ],
                ]
            ),
            "cardPlayer" => new Scene(
                title: "Card player",

                description: /* @lang twig */ <<<'TWIG'
                    Somewhat off the road you see a camping site. A beautiful young man sits by a fire, playing Klondike,
                    and a hand-drawn carriage with a broken wheel stands nearby.
                    
                    The young man notices you. <l:voice>Finally! Another person!</l:voice> he shouts and smiles.
                    <l:voice>I'm glad you're here! See, my carriage is broken and I'm in desperate need of some funds
                    to have it fixed. But I'm not begging, no, I'm offer you a game instead!</l:voice>.
                    
                    You hesitate for a moment but then decide to listen to his problems.
                    <l:voice player>Before I decide</l:voice>, you start, <l:voice>what game do you have in mind?</l:voice>.
                    
                    <l:voice>Ah! How very nice of you! You see, I do like card games a lot. You pay {{ costs }} gold and
                    draw three cards out of my deck of 24 cards</l:voice> he explains.
                    <l:voice>They are all the same numbers? You get twice your gold 
                    back. Two are the same number? We split the gold. They are all different? I keep your 
                    contribution to my wheel funds.</l:voice>
                    
                    Then, he winks with a mischievous smile. <l:voice>But when they are all aces? I give you all the
                    gold in this pot!</l:voice> He shows you the pot. From a quick glance, you see
                    {% if jackpot > 10000 %} a lot {% elseif jackpot > 1000 %} quite a bit {% else %} some {% endif %}
                    gold inside.
                    
                    What do you do?
                    TWIG,
                templateClass: CrazyAudreySpecialTemplate::class,
                templateConfig: [
                    "winChance" => new Possibilities(4, [0.17, 1.04, 12.50], totalWeights: 100),
                    "colors" => "six,seven,eight,nine,ten,jack,queen,king",
                    "costs" => 100,
                    "jackpot" => true,
                    "jackpotFactor" => 0.5,
                    "rewards" => [
                        "jackpot" => new Reward(),
                        "majorWin" => new Reward(WealthHandler::GoldReward, 200),
                        "minorWin" => new Reward(WealthHandler::GoldReward, 50),
                        "lost" => new Reward(),
                    ],
                    "texts" => [
                        "run" => /* @lang Twig */ <<<'Twig'
                            You evaluate your chances and decide that gambling is not for you. You excuse yourself and
                            continue on your way.
                            Twig,
                        "notEnoughGold" => /* @lang Twig */ <<<'Twig'
                            You remember that the man asked for <l:highlight>{{ costs }} gold</l:highlight>. You check
                            your pockets and realize you don't have enough gold to play. You excuse yourself and
                            continue on your way.
                            Twig,
                        "jackpot" => /* @lang Twig */ <<<'Twig'
                            You agree to this game and pay <l:highlight>{{ costs }} gold</l:highlight> gold. The man
                            shuffles the cards, you split them into two piles and he combines them again. Then he offers
                            you the cards.
                            
                            You draw the first card and it is <l:highlight>a ace!</l:highlight>
                            
                            You draw the second card, and it is <l:highlight>another ace!</l:highlight>
                            
                            The man clearly is nervous. You either get half your money back, or the jackpot. So what will
                            it be?
                            
                            You draw the third card.
                            
                            It is another <l:highlight>ace!</l:highlight>

                            The man, clearly annoyed about your unholy luck, hands you the pot.
                            <l:voice>A game is a game, a promise is a promise</l:voice>, he says.
                            Twig,
                        "majorWin" => /* @lang Twig */ <<<'Twig'
                            You agree to this game and pay <l:highlight>{{ costs }} gold</l:highlight> gold. The man
                            shuffles the cards, you split them into two piles and he combines them again. Then he offers
                            you the cards.
                            
                            You draw the first card and it is <l:highlight>{{colors[0]}}!</l:highlight>
                            
                            You draw the second card, and it is <l:highlight>a {{colors[1]}}!</l:highlight>
                            
                            You draw the third card.
                            
                            It is <l:highlight>a {{colors[2]}}!</l:highlight>

                            The man smiles and hands you back your gold. He then draws some gold out of his pot and
                            hands it to you. <l:voice>A game is a game, a promise is a promise</l:voice>, he says.
                            Twig,
                        "minorWin" => /* @lang Twig */ <<<'Twig'
                            You agree to this game and pay <l:highlight>{{ costs }} gold</l:highlight> gold. The man
                            shuffles the cards, you split them into two piles and he combines them again. Then he offers
                            you the cards.
                            
                            You draw the first card and it is <l:highlight>{{colors[0]}}!</l:highlight>
                            
                            You draw the second card, and it is <l:highlight>a {{colors[1]}}!</l:highlight>
                            
                            You draw the third card.
                            
                            It is <l:highlight>a {{colors[2]}}!</l:highlight>

                            The man smiles and hands you back half of your gold and puts the other half into his pot.
                            <l:voice>A game is a game, a promise is a promise</l:voice>, he says.
                            Twig,
                        "lost" => /* @lang Twig */ <<<'Twig'
                            You agree to this game and pay <l:highlight>{{ costs }} gold</l:highlight> gold. The man
                            shuffles the cards, you split them into two piles and he combines them again. Then he offers
                            you the cards.
                            
                            You draw the first card and it is <l:highlight>{{colors[0]}}!</l:highlight>
                            
                            You draw the second card, and it is <l:highlight>a {{colors[1]}}!</l:highlight>
                               
                            You draw the third card.
                            
                            It is <l:highlight>a {{colors[2]}}!</l:highlight>

                            The man grins and and removes all your gold into his pot.
                            <l:voice>A game is a game, a promise is a promise</l:voice>, he says, with a stress that
                            feels a bit like a thread.
                            Twig,
                    ]
                ],
                tags: [SpecialTemplate::SceneTag],
                properties: [
                    "colors" => [
                        "title" => "light-cyan",
                        "stage" => "dark-cyan",
                        "highlight" => "light-cyan",
                        "voice" => "light-yellow",
                        "player" => "light-magenta",
                    ],
                ]
            ),
        ];

        foreach ($scenes as $scene) {
            $manager->persist($scene);
        }

        $manager->flush();
    }
}