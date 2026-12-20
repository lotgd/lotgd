<?php
declare(strict_types=1);

namespace LotGD2\Event;

use Symfony\Contracts\EventDispatcher\Event;

class OptionExtensionEvent extends Event
{
    public function __construct(
        /**
         * @var array<string, string>
         */
        private(set) array $options
    ) {

    }

    public function add(string $id, string $label): void {
        $this->options[$label] = $id;
    }
}
