<?php
declare(strict_types=1);

namespace LotGD2\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LotGD2\Entity\DataObject\Chance;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Game\Scene\SceneTemplate\Special\StumbleSpecialTemplate;
use LotGD2\Game\Scene\SceneTemplate\SpecialTemplate;

class SpecialSceneFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $scenes = [
            "stumbleBearTrap" => new Scene(
                title: "You stumbled! - Bear Trap",
                description: /* @lang twig */ <<<Twig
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
                description: /* @lang twig */ <<<Twig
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
                description: /* @lang twig */ <<<Twig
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
        ];

        foreach ($scenes as $scene) {
            $manager->persist($scene);
        }

        $manager->flush();
    }
}