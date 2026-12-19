<?php
declare(strict_types=1);

namespace LotGD2\Entity\Contract;

use Stringable;

/**
 * @template T of array<string, mixed> = array<string, mixed>
 */
interface PropertyInterface extends Stringable
{
    /** @var null|T  */
    public ?array $properties {
        get;
        set;
    }

    public function getProperty(string $name, mixed $default = null): mixed;
    public function setProperty(string $name, mixed $value): static;

    /**
     * @return T
     */
    public function getProperties(): array;

    /**
     * @param T $properties
     * @return self
     */
    public function setProperties(array $properties): self;
}
