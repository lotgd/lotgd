<?php
declare(strict_types=1);

namespace LotGD2\Tests\Event;

use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\RewardEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RewardEvent::class)]
class RewardEventTest extends TestCase
{
    public function testConstructorStoresArgumentsAndInitializesAlert(): void
    {
        $entity = $this->createStub(PropertyInterface::class);
        $reward = $this->createStub(Reward::class);
        $event = $this->createEvent($entity, $reward);

        $this->assertSame($entity, $event->entity);
        $this->assertSame($reward, $event->reward);
        $this->assertNull($event->alert);
    }

    public function testSetAlertCanReplaceExistingAlert(): void
    {
        $event = $this->createEvent();
        $firstAlert = $this->createStub(AlertParagraph::class);
        $secondAlert = $this->createStub(AlertParagraph::class);

        $event->setAlert($firstAlert);
        $this->assertSame($firstAlert, $event->alert);

        $event->setAlert($secondAlert);
        $this->assertSame($secondAlert, $event->alert);
    }

    private function createEvent(?PropertyInterface $entity = null, ?Reward $reward = null): RewardEvent
    {
        return new RewardEvent(
            $entity ?? $this->createStub(PropertyInterface::class),
            $reward ?? $this->createStub(Reward::class),
        );
    }
}