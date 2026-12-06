<?php
declare(strict_types=1);

namespace LotGD2\Form\DataMapper;

use LotGD2\Entity\DataObject\Possibilities;
use Symfony\Component\Form\DataMapperInterface;
use Traversable;

/**
 * Converts between array-type form and Possibilities-Entity.
 */
readonly class PossibilitiesDataMapper implements DataMapperInterface {
    /**
     * @param int<2, max> $outcomes
     */
    public function __construct(private int $outcomes) {}

    /**
     * @param mixed $viewData
     * @param Traversable<string, mixed> $forms
     * @return void
     */
    public function mapDataToForms(mixed $viewData, Traversable $forms): void
    {
        $forms = iterator_to_array($forms);
        $weights = $viewData->weights ?? [];

        // Set the data for each weight.
        for ($i = 0; $i < $this->outcomes - 1; $i++) {
            $forms['weights_'.$i]->setData($weights[$i] ?? null);
        }

        $forms['totalWeights']->setData($viewData->totalWeights ?? 100);
    }

    /**
     * @param Traversable<string, mixed> $forms
     * @param mixed $viewData
     * @return void
     */
    public function mapFormsToData(Traversable $forms, mixed &$viewData): void
    {
        $forms = iterator_to_array($forms);
        $viewData ??= new Possibilities(
            $this->outcomes,
            array_fill(0, $this->outcomes - 1, 0)
        );

        $viewData->outcomes = $this->outcomes;
        $weights = [];
        for ($i = 0; $i < $this->outcomes - 1; $i++) {
            $weights[] = $forms['weights_'.$i]->getData();
        }

        $viewData->setWeights($weights);
        $viewData->totalWeights = $forms['totalWeights']->getData();
    }
}