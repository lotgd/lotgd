<?php
declare(strict_types=1);

namespace LotGD2\Entity\Common;

use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Entity\Mapped\Character;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\Stage;

/**
 * @template T of array<string, mixed> = array<string, mixed>
 * @require-implements PropertyInterface<T>
 */
trait PropertyTrait
{
    public function getProperty(string $name, mixed $default = null): mixed
    {
        return $this->properties[$name] ?? $default;
    }

    public function setProperty(string $name, mixed $value): static
    {
        $properties = $this->properties;
        $properties[$name] = $value;
        $this->properties = $properties;
        return $this;
    }

    /**
     * @return T
     */
    public function getProperties(): array
    {
        return $this->properties ?? [];
    }

    /**
     * @param T $properties
     * @return self
     */
    public function setProperties(?array $properties): self
    {
        $this->properties = array_replace_recursive($this->properties ?? [], $properties ?? []);
        return $this;
    }
}