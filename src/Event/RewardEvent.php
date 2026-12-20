<?php
declare(strict_types=1);

namespace LotGD2\Event;

use LotGD2\Entity\AlertParagraph;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\DataObject\Reward;
use Symfony\Contracts\EventDispatcher\Event;

class RewardEvent extends Event
{
    private(set) ?AlertParagraph $alert = null;

    public function __construct(
        public readonly PropertyInterface $entity,
        public readonly Reward $reward,
    ) {

    }

    public function setAlert(AlertParagraph $alert): void {
        $this->alert = $alert;
    }
}
