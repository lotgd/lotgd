<?php
declare(strict_types=1);

namespace LotGD2\Entity\DataObject;

/**
 *
 */
class Reward
{
    public function __construct(
        public null|string $name = null {
            get => $this->name;
            set => $value;
        },

        public null|int $amount = null {
            get => $this->amount;
            set => $value;
        },
    ) {

    }
}
