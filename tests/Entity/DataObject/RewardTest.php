<?php
declare(strict_types=1);

namespace LotGD2\Tests\Entity\DataObject;

use LotGD2\Entity\DataObject\Reward;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Reward::class)]
class RewardTest extends TestCase
{
    private function createReward(?string $name = null, ?int $amount = null): Reward
    {
        return new Reward($name, $amount);
    }

    public function testDefaults(): void
    {
        $reward = $this->createReward();

        $this->assertNull($reward->name);
        $this->assertNull($reward->amount);
    }

    #[TestWith(["gold", 10])]
    #[TestWith(["", 0])]
    #[TestWith([null, -5])]
    #[TestWith(["gems", null])]
    public function testConstructor(?string $name, ?int $amount): void
    {
        $reward = $this->createReward($name, $amount);

        $this->assertSame($name, $reward->name);
        $this->assertSame($amount, $reward->amount);
    }

    #[TestWith(["gold", 10])]
    #[TestWith(["", 0])]
    #[TestWith([null, null])]
    public function testPropertiesCanBeChanged(?string $name, ?int $amount): void
    {
        $reward = $this->createReward("initial", 1);
        $reward->name = $name;
        $reward->amount = $amount;

        $this->assertSame($name, $reward->name);
        $this->assertSame($amount, $reward->amount);
    }
}