<?php
declare(strict_types=1);

namespace LotGD2\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\SceneActionGroup;
use LotGD2\Form\Scene\SceneTemplate\BankTemplateType;
use LotGD2\Form\Scene\SceneTemplate\DragonTemplateType;
use LotGD2\Form\Scene\SceneTemplate\FightTemplateType;
use LotGD2\Form\Scene\SceneTemplate\HealerTemplateType;
use LotGD2\Form\Scene\SceneTemplate\InnTemplateType;
use LotGD2\Form\Scene\SceneTemplate\TrainingTemplateType;
use LotGD2\Game\Scene\SceneTemplate\BankTemplate;
use LotGD2\Game\Scene\SceneTemplate\DragonTemplate;
use LotGD2\Game\Scene\SceneTemplate\FightTemplate;
use LotGD2\Game\Scene\SceneTemplate\HealerTemplate;
use LotGD2\Game\Scene\SceneTemplate\InnTemplate;
use LotGD2\Game\Scene\SceneTemplate\SimpleShopTemplate;
use LotGD2\Game\Scene\SceneTemplate\TrainingTemplate;

class SceneFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        /** @var Scene[] $scenes */
        $scenes = [
            "village" => new Scene(
                    title: "Village square",
                    description: <<<TXT
                        People are busy going on errands. No one really sees you. There are different 
                        shops around the square. The village is surrounded by a deep, black forest.
                        TXT,
                    actionGroups: [
                        new SceneActionGroup(
                            title: "Outside",
                            sorting: 0,
                        ),
                        new SceneActionGroup(
                            title: "Blade alley",
                            sorting: 1,
                        ),
                        new SceneActionGroup(
                            title: "Market place",
                            sorting: 2,
                        ),
                        new SceneActionGroup(
                            title: "Tavern street",
                            sorting: 3,
                        ),
                    ],
                    defaultScene: true,
                    properties: [
                        "colors" => [
                            "title" => "light-green",
                            "stage" => "light-white",
                            "highlight" => "light-yellow",
                            "voice" => "dark-white",
                            "player" => "dark-magenta",
                        ],
                    ],
                ),
            "forest" => new Scene(
                title: "The forest",
                description: <<<TXT
                    The forest is home to evil monsters, critters, and people that prefer more 
                    discreet places than a lively village. The dense trees and the shades from the leaves restrict your vision
                    to a few meters at most. If not for your trained eyes, the paths would stay hidden. You move as silently
                    a mild breeze over the earth you are walking. You try to avoid to step on little branches or any of the
                    bleached, brittle bones that scatter the floor. You are trying to hide your presence from the things living here.
                    TXT,
                templateClass: FightTemplate::class,
                templateConfig: new FightTemplateType()->getDefaultData(),
                actionGroups: [
                    new SceneActionGroup(
                        title: "Edge of the forest",
                        sorting: 0,
                    ),
                    new SceneActionGroup(
                        title: "Deep in the forest",
                        sorting: 10,
                    ),
                ],
                properties: [
                    "colors" => [
                        "title" => "light-white",
                        "stage" => "dark-white",
                        "highlight" => "light-yellow",
                        "voice" => "dark-green",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "healer" => new Scene(
                title: "Healer's Hut",
                description: <<<TXT
                    You duck into the small smoke-filled grass hut. he pungent aroma makes you cough, attracting the attention of a 
                    grizzled old person that does a remarkable job of reminding you of a rock, which probably explains why you didn't 
                    notice them until now. Couldn't be your failure as a warrior. Nope, definitely not.
                    TXT,
                templateClass: HealerTemplate::class,
                templateConfig: new HealerTemplateType()->getDefaultData(),
                properties: [
                    "colors" => [
                        "title" => "light-cyan",
                        "stage" => "dark-cyan",
                        "highlight" => "light-cyan",
                        "voice" => "dark-yellow",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "weapons" => new Scene(
                title: "MightyE's weapon shop",
                description: <<<HTML
                    <l:highlight>MightyE</l:highlight> stands behind a table and doesn't seemingly care when you enter the shop. 
                    From experience, you know that he is aware of every single one of your movements. He might be a humble
                    merchant, but one who still has the aura of a man who used his wares to kill opponents way stronger than
                    yourself.
                    
                    The massive handle of a claymore is visible behind his back. Its shimmers in the light of the torches 
                    brighter than his bald head he keeps shaving for strategic advantages, in addition to nature insisting
                    on a certain level of baldness.
                    
                    Finally, <l:highlight>MightyE</l:highlight> nods at you, stroking his goatee and wishing for an excuse to use one of his weapons.
                    HTML,
                templateClass: SimpleShopTemplate::class,
                templateConfig: [
                    "type" => "weapon",
                    "items" => [
                        ["name" => "Round stone", "strength" => 1, "price" => 49],
                        ["name" => "Pointy stone", "strength" => 2, "price" => 225],
                        ["name" => "Stone on a stick", "strength" => 3, "price" => 585],
                        ["name" => "Trowel", "strength" => 4, "price" => 990],
                        ["name" => "Short axe", "strength" => 5, "price" => 1575],
                        ["name" => "Garden hook", "strength" => 6, "price" => 2250],
                        ["name" => "Torch", "strength" => 7, "price" => 2790],
                        ["name" => "Pitchfork", "strength" => 8, "price" => 3420],
                        ["name" => "Shovel", "strength" => 9, "price" => 4230],
                        ["name" => "Hedge trimmer", "strength" => 10, "price" => 5040],
                        ["name" => "Axe", "strength" => 11, "price" => 5850],
                        ["name" => "Woodcarving Knife", "strength" => 12, "price" => 6840],
                        ["name" => "Cheap woodcutter axe", "strength" => 13, "price" => 8010],
                        ["name" => "Sharp woodcutter axe", "strength" => 14, "price" => 9000],
                        ["name" => "Large woodcutter axe", "strength" => 15, "price" => 10350],
                    ],
                    "text" => [
                        "peruse" => <<<HTML
                            You stroll up to the counter and try your best to look like you know what most 
                            of these contraptions do. MightyE looks at you and says, <l:voice>I'll give you 
                            <l:highlight>{{ amount }}</l:highlight> trade-in value for your 
                            <l:highlight>{{ item }}</l:highlight>. Just click on the weapon you wish to buy, what ever 
                            <l:quote>click</l:quote> means</l:voice>, and looks utterly confused. He stands 
                            there for a few seconds, snapping his fingers and wondering if that is what is meant by 
                            <l:quote>click</l:quote>, before returning to his work: stand there and looking good.
                            HTML,
                        "itemNotFound" => <<<TXT
                            MightyE looks at you, confused for a second, then realizes that 
                            you've apparently taken one too many bonks on the head, and nods and smiles.
                            TXT,
                        "buy" => <<<HTML
                            MightyE takes your <l:highlight>{{ item }}</l:highlight> and promptly puts a price on it, 
                            setting it out for display with the rest of his weapons.
                            
                            In return, he hands you a shiny new <l:highlight>{{ newitem }}</l:highlight> which you swoosh 
                            around the room, nearly taking off MightyE's head, which he deftly ducks; you're not the first 
                            person to exuberantly try out a new weapon.
                            HTML,
                        "notEnoughGold" => <<<TXT
                            Waiting until MightyE looks away, you reach carefully for the 
                            <l:highlight>{{ newitem }}</l:highlight>, which you silently remove from the rack upon which 
                            it sits. Secure in your theft, you turn around and head for the door, swiftly, quietly, like 
                            a ninja, only to discover that upon reaching the door, the ominous MightyE stands, blocking 
                            your exit. You execute a flying kick. Mid-flight, you hear the <l:voice>SHING</l:voice> 
                            of a sword leaving its sheath… your foot is gone. You land on your stump, and MightyE stands 
                            in the doorway, claymore once again in its back holster, with no sign that it had been used, 
                            his arms folded menacingly across his burly chest. <l:voice>Perhaps you'd like to pay for that?
                            </l:voice> is all he has to say as you collapse at his feet, lifeblood staining the planks 
                            under your remaining foot.
                            
                            You wake up some time later, having been tossed unconscious into the street.
                            TXT,
                    ],
                ],
                properties: [
                    "colors" => [
                        "title" => "light-white",
                        "stage" => "dark-white",
                        "highlight" => "dark-magenta",
                        "voice" => "light-cyan",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "armors" => new Scene(
                title: "Pegasus armor",
                description: <<<TXT
                    The fair and beautiful Pegasus greets you with a warm smile as you stroll over 
                    to her brightly colored wagon, which is placed, not out of coincidence, right next to MightyE's weapon
                    shop.
                    
                    Her outfit is as brightly coloured and outrageous as her wagon, and it is almost (but not quite)
                    enough to make you look away from her huge grey eyes and flashes of her skin between her 
                    not-quite-sufficient clothes.
                    TXT,
                templateClass: SimpleShopTemplate::class,
                templateConfig: [
                    "type" => "armor",
                    "items" => [
                        ["name" => "Fuzzy Slippers", "strength" => 1, "price" => 49],
                        ["name" => "Flannel Pajamas", "strength" => 2, "price" => 225],
                        ["name" => "Homespun Longjohns", "strength" => 3, "price" => 585],
                        ["name" => "Homespun Undershirt", "strength" => 4, "price" => 990],
                        ["name" => "Knitted Socks", "strength" => 5, "price" => 1575],
                        ["name" => "Knitted Gloves", "strength" => 6, "price" => 2250],
                        ["name" => "Old Leather Boots", "strength" => 7, "price" => 2790],
                        ["name" => "Homespun Pants", "strength" => 8, "price" => 3420],
                        ["name" => "Homespun Tunic", "strength" => 9, "price" => 4230],
                        ["name" => "Gypsy Cape", "strength" => 10, "price" => 5040],
                        ["name" => "Old Leather Cap", "strength" => 11, "price" => 5850],
                        ["name" => "Old Leather Bracers", "strength" => 12, "price" => 6840],
                        ["name" => "Traveller\'s Shield", "strength" => 13, "price" => 8010],
                        ["name" => "Old Leather Pants", "strength" => 14, "price" => 9000],
                        ["name" => "Old Leather Tunic", "strength" => 15, "price" => 10350],
                    ],
                    "text" => [
                        "peruse" => <<<HTML
                            You look over the various pieces of apparel, and wonder if Pegasus would be so 
                            good as to try some of them on for you, when you realize that she is busy staring dreamily 
                            at MightyE through the window of his shop as he, bare-chested, demonstrates the use of one 
                            of his fine wares to a customer.
                            
                            Noticing for a moment that you are browsing her wares, she glances at your 
                            <l:highlight>{{ item }}</l:highlight> and says that she'll give you 
                            <l:highlight>{{ amount }} gold</l:highlight> for them.
                            HTML,
                        "itemNotFound" => <<<HTML
                            Pegasus looks at you, confused for a second, then realizes that 
                            you've apparently taken one too many bonks on the head, and nods and smiles.
                            HTML,
                        "buy" => <<<HTML
                            Pegasus takes your gold, and much to your surprise she also takes your <l:highlight>{{ item }}</l:highlight> and 
                            promptly puts a price on it, setting it neatly on another stack of clothes.
                            
                            In return, she hands you a beautiful new <l:highlight>{{ newitem }}</l:highlight>.
                            
                            You begin to protest, <l:voice player>Won't I look silly wearing nothing but my 
                            <l:highlight>{{ newitem }}</l:highlight></l:voice> you ask. You ponder it a moment, and then 
                            realize that everyone else in the town is doing the same thing. 
                            <l:voice player>Oh well, when in Rome...</l:voice>
                            HTML,
                        "notEnoughGold" => <<<HTML
                            Waiting until Pegasus looks away, you reach carefully for the 
                            <l:highlight>{{ newitem }}</l:highlight>, which you 
                            silently remove from the stack of clothes on which it sits. Secure in your theft, you 
                            begin to turn around only to realize that your turning action is hindered by a fist 
                            closed tightly around your throat. Glancing down, you trace the fist to the arm on 
                            which it is attached, which in turn is attached to a very muscular 
                            <l:highlight>MightyE</l:highlight>. You try to 
                            explain what happened here, but your throat doesn't seem to be able to open up to let 
                            your voice through, let alone essential oxygen.
                            
                            As darkness creeps in on the edge of your vision, you glance pleadingly, but futilely at 
                            Pegasus who is staring dreamily at MightyE, her hands clutched next to her face, which 
                            is painted with a large admiring smile.
                            
                            You wake up some time later, having been tossed unconscious into the street.
                            HTML,
                    ],
                ],
                properties: [
                    "colors" => [
                        "title" => "light-magenta",
                        "stage" => "dark-magenta",
                        "highlight" => "light-magenta",
                        "voice" => "dark-cyan",
                        "player" => "light-white",
                    ],
                ],
            ),
            "bank" => new Scene(
                title: "Ye Olde Bank",
                description: /* @lang Twig */ <<<Twig
                    As you approach the pair of impressive carved rock crystal doors, they part to 
                    to allow you entrance into the bank. You find yourself standing in a room of exquisitely vaulted
                    ceilings of carved stone. Light filters through tall windows in shafts of soft radiance. About you,
                    clerks are bustling back and forth. The sound of gold being counted can be heard, though the treasure 
                    is nowhere to be seen.
                    
                    You walk up to a counter of jet black marble.
                    
                    {{ tellerName }}, a petite woman in an immaculately tailored business dress, greets you from behind reading 
                    spectacles with polished silver frames.
                    
                    <l:voice player>Greetings, my good lady</l:voice>, you greet her, <l:voice player>Might I inquire as to my balance this fine day?</l:voice>
                    
                    {{ tellerName }} blinks for a moment and then smiles. <l:voice>Hmm, <l:highlight>{{ character.name }}</l:highlight>, let's see .....</l:voice> she mutters 
                    as she scans down a page in her ledger.

                    {% if goldInBank > 0 %}
                        <l:voice>Ah, yes, here we are. You have <l:highlight>{{ goldInBank }}</l:highlight> gold in our prestigous bank. Is there anything else I can do for you?</l:voice>
                    {% elseif goldInBank < 0 %}
                        <l:voice>Ah, yes, here we are. You have a depth of <l:highlight>{{ goldInBank|abs }}</l:highlight> gold that you own to our prestigous bank. Is there anything else I can do for you?</l:voice>
                    {% else %}
                        <l:voice>No, I'm afraid you currently do not own an account with our bank. Do you want to open one?</l:voice>
                    {% endif %}
                    Twig,
                templateClass: BankTemplate::class,
                templateConfig: new BankTemplateType()->getDefaultData(),
                properties: [
                    "colors" => [
                        "title" => "light-yellow",
                        "stage" => "dark-yellow",
                        "highlight" => "light-yellow",
                        "voice" => "dark-cyan",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "training" => new Scene(
                title: "Bluspring's Warrior Training",
                description: /* @lang Twig */ <<<Twig
                    The sound of conflict surrounds you. The clang of weapons in grisly battle inspires your warrior heart.
                    <l:highlight>{{ master.name }}</l:highlight> stands ready to evaluate you.
                    Twig,
                templateClass: TrainingTemplate::class,
                templateConfig: new TrainingTemplateType()->getDefaultData(),
                properties: [
                    "colors" => [
                        "title" => "light-white",
                        "stage" => "dark-white",
                        "highlight" => "light-yellow",
                        "voice" => "dark-cyan",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "dragon" => new Scene(
                title: "Seek out the Green Dragon",
                description: /* @lang Twig */ <<<Twig
                    You approach the blackened entrance of a cave deep in the forest, though the trees are scorched to 
                    stumps for a hundred yards all around. A thin tendril of smoke escapes the roof of the cave's 
                    entrance, and is whisked away by a suddenly cold and brisk wind. The mouth of the cave lies up a 
                    dozen feet from the forest floor, set in the side of a cliff, with debris making a conical ramp 
                    to the opening. Stalactites and stalagmites near the entrance trigger your imagination to inspire 
                    thoughts that the opening is really the mouth of a great leech.
                    
                    You cautiously approach the entrance of the cave, and as you do, you hear, or perhaps feel a deep 
                    rumble that lasts thirty seconds or so, before silencing to a breeze of sulfur-air which wafts out 
                    of the cave. The sound starts again, and stops again in a regular rhythm.
                    
                    You clamber up the debris pile leading to the mouth of the cave, your feet crunching on the 
                    apparent remains of previous heroes, or perhaps hors d'oeuvres.
                    
                    Every instinct in your body wants to run, and run quickly, back to the warm inn.
                    What do you do?
                    Twig,
                templateClass: DragonTemplate::class,
                templateConfig: new DragonTemplateType()->getDefaultData(),
                properties: [
                    "colors" => [
                        "title" => "light-red",
                        "stage" => "dark-red",
                        "highlight" => "light-green",
                        "voice" => "light-yellow",
                        "player" => "dark-magenta",
                    ],
                ],
            ),
            "inn" => new Scene(
                title: 'The Boar\'s Head Inn',
                description: /* @lang Twig */ <<<Twig
                    You duck into a dim tavern that you know well. The pungent aroma of pipe tobacco fills the air.
                    
                    {% if gender.partner == 'male' %}
                        You wave to several patrons that you know, and wink at <l:highlight>{{ patron.male }}</l:highlight>, {{ patronBanter.male }}.
                    {% else %}
                        You wave to several patrons that you know, and wink at <l:highlight>{{ patron.female }}</l:highlight>, {{ patronBanter.female }}.
                    {% endif %}
                    <l:highlight>{{ innKeeper }}</l:highlight> the innkeeper stands behind his counter, chatting with someone. You can't quite make out what he is
                    saying, but it's something about {{ innKeeperBanter }}.
                    Twig,
                templateClass: InnTemplate::class,
                templateConfig: new InnTemplateType()->getDefaultData(),
                properties: [
                    "colors" => [
                        "title" => "light-purple",
                        "stage" => "dark-magenta",
                        "highlight" => "light-green",
                        "voice" => "light-yellow",
                        "player" => "dark-magenta",
                    ],
                ],
            )
        ];

        $villageToForestConnection = $scenes["village"]->connectTo($scenes["forest"], sourceLabel: "The forest", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(0)->addConnection($villageToForestConnection);

        $villageToWeaponsConnection = $scenes["village"]->connectTo($scenes["weapons"], sourceLabel: "MightyE's weapons", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(2)->addConnection($villageToWeaponsConnection);

        $villageToArmorsConnection = $scenes["village"]->connectTo($scenes["armors"], sourceLabel: "Pegasus armors", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(2)->addConnection($villageToArmorsConnection);

        $villageToArmorsConnection = $scenes["village"]->connectTo($scenes["bank"], sourceLabel: "Ye Olde Bank", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(2)->addConnection($villageToArmorsConnection);

        $villageToInnConnection = $scenes["village"]->connectTo($scenes["inn"], sourceLabel: "The Boar's Head", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(3)->addConnection($villageToInnConnection);

        $forestToHealerConnection = $scenes["forest"]->connectTo($scenes["healer"], sourceLabel: "Healer's Hut", targetLabel: "Back to the forest");
        $scenes["forest"]->actionGroups->get(0)->addConnection($forestToHealerConnection);

        $forestToDragonConnection = $scenes["forest"]->connectTo($scenes["dragon"], sourceLabel: "The Dragon's Cave", targetLabel: "Back to the forest", sourceExpression: "character.level >= 15");
        $scenes["forest"]->actionGroups->get(1)->addConnection($forestToDragonConnection);

        $villageToTrainingConnection = $scenes["village"]->connectTo($scenes["training"], sourceLabel: "Bluspring's Warrior Training", targetLabel: "Back to the village");
        $scenes["village"]->actionGroups->get(1)->addConnection($villageToTrainingConnection);

        foreach ($scenes as $scene) {
            $manager->persist($scene);
        }

        $manager->flush();
    }
}