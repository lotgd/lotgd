<?php
declare(strict_types=1);

namespace LotGD2\Entity\DataObject;

use LotGD2\Validator\ValidPossibilities;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entity to describe possibilities and their probabilities.
 *
 * While a Chance describes a binary outcome, a Possibilities describes a set of outcomes.
 * For simple sets of outcomes with equal weights, like throwing a dice, the methods of a DiceBag should be used directly
 *  and there is no need to use this entity.
 * However, lets imagine you have a dice with 6 sides - three sides have one eye, two sides have two eyes, and one side
 *  has three eyes. For this, you could use this entity together with the DiceBag.
 */
#[ValidPossibilities]
class Possibilities
{
    /**
     * @var null|int<2, max>
     */
    #[Assert\NotBlank]
    #[Assert\Range(min: 2)]
    public null|int $outcomes = 2 {
        get => $this->outcomes;
        set => $value;
    }

    /**
     * @var null|list<int<0, max>|float>
     */
    #[Assert\NotBlank]
    #[Assert\All([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\Range(min: 0)])]
    private(set) null|array $weights = null {
        get => $this->weights;
        set => $value;
    }

    /**
     * @var null|list<int<0, max>|float>
     */
    public null|array $allWeights {
        get {
            if ($this->weights === null) {
                return null;
            }

            if (count($this->weights) === $this->outcomes) {
                return $this->weights;
            }

            if (count($this->weights) === $this->outcomes - 1) {
                return [... $this->weights, max(0, $this->totalWeights - array_sum($this->weights))];
            }

            throw new \InvalidArgumentException("Too few weights. Expected {$this->outcomes} or one less.");
        }
    }

    #[Assert\NotBlank]
    #[Assert\Range(min: 1)]
    public null|int|float $totalWeights = 100 {
        get => $this->totalWeights;
        set => $value;
    }

    /**
     * @param int<2, max> $outcomes
     * @param list<int<0, max>|float>|null $weights
     * @param int<0, max>|float|null $totalWeights
     */
    public function __construct(
        int $outcomes,
        null|array $weights = null,
        null|int|float $totalWeights = null
    ) {
        $this->outcomes = $outcomes;
        $this->totalWeights = $totalWeights;

        $this->setWeights($weights);
    }

    /**
     * @param list<int<0, max>|float> $weights
     * @return void
     */
    public function setWeights(array $weights): void
    {
        if (count($weights) > $this->outcomes) {
            throw new \InvalidArgumentException("Too many weights. Expected {$this->outcomes} or one less.");
        }

        if (count($weights) < $this->outcomes - 1) {
            throw new \InvalidArgumentException("Too few weights. Expected {$this->outcomes} or one less.");
        }

        $this->weights = $weights;

        if (count($weights) === $this->outcomes and array_sum($weights) !== $this->totalWeights) {
            $this->totalWeights = array_sum($weights);
        }
    }

    public function precision(): int
    {
        return (int)ceil(log10($this->totalWeights ?? 1));
    }
}