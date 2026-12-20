<?php
declare(strict_types=1);

namespace LotGD2\Tests\Game;

use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\RewardEvent;
use LotGD2\Game\RewardService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

#[CoversClass(RewardService::class)]
#[UsesClass(RewardEvent::class)]
#[UsesClass(Reward::class)]
class RewardServiceTest extends TestCase
{
    #[TestWith([false])]
    #[TestWith([true])]
    public function testClaimDispatchesRewardEventAndReturnsAlert(bool $withAlert): void
    {
        $entity = $this->createStub(PropertyInterface::class);
        $reward = new Reward('gold', 10);
        $alert = $withAlert ? $this->createStub(AlertParagraph::class) : null;

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->once())
            ->method('dispatch')
            ->willReturnCallback(function (object $event, ?string $eventName = null) use ($entity, $reward, $alert): object {
                $this->assertInstanceOf(RewardEvent::class, $event);
                $this->assertSame(RewardService::ClaimEvent, $eventName);
                $this->assertSame($entity, $event->entity);
                $this->assertSame($reward, $event->reward);
                if ($alert !== null) {
                    $event->setAlert($alert);
                }
                return $event;
            });

        $this->assertSame($alert, $this->createService($dispatcher)->claim($entity, $reward));
    }

    private function createService(EventDispatcherInterface $dispatcher): RewardService
    {
        return new RewardService($dispatcher);
    }
}