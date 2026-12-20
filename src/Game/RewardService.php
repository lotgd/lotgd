<?php
declare(strict_types=1);

namespace LotGD2\Game;

use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\DataObject\Reward;
use LotGD2\Event\RewardEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Service to claim rewards for entities.
 */
class RewardService
{
    const string FormExtensionEvent = "lotgd2_event_RewardService_formExtensionEvent";
    const string ClaimEvent = "lotgd2_event_RewardService_claim";

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {

    }

    /**
     * Call to claim a reward for a given entity.
     * @param PropertyInterface $entity
     * @param Reward $reward
     * @return AlertParagraph|null
     */
    public function claim(PropertyInterface $entity, Reward $reward): ?AlertParagraph
    {
        $claimEvent = $this->eventDispatcher->dispatch(new RewardEvent($entity, $reward), self::ClaimEvent);
        return $claimEvent->alert;
    }
}