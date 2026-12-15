<?php
declare(strict_types=1);

namespace LotGD2\Tests\Form\DataObject;

use LotGD2\Entity\DataObject\Possibilities;
use LotGD2\Form\DataMapper\PossibilitiesDataMapper;
use LotGD2\Form\DataObject\PossibilitiesType;
use LotGD2\Validator\ValidPossibilities;
use LotGD2\Validator\ValidPossibilitiesValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\OptionsResolver\Exception\ExceptionInterface;
use Symfony\Component\Validator\Validation;

#[CoversClass(PossibilitiesType::class)]
#[CoversClass(Possibilities::class)]
#[CoversClass(ValidPossibilities::class)]
#[CoversClass(ValidPossibilitiesValidator::class)]
#[CoversClass(PossibilitiesDataMapper::class)]
class PossibilitiesTypeTest extends TypeTestCase
{
    protected function setUp(): void
    {
        $this->dispatcher = $this->createStub(EventDispatcherInterface::class);

        parent::setUp();
    }

    protected function getExtensions(): array
    {
        return [new ValidatorExtension(Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator())];
    }

    public function testChanceLabelsCanBeCustomized(): void
    {
        $form = $this->factory->create(PossibilitiesType::class, null, [
            'outcomes' => 4,
            'labels' => [0 => 'Jackpot', 2 => 'Minor win'],
        ]);
        $view = $form->createView();

        $this->assertSame('Jackpot', $view['weights_0']->vars['label']);
        $this->assertSame('Occurs in 2 cases', $view['weights_1']->vars['label']);
        $this->assertSame('Minor win', $view['weights_2']->vars['label']);
        $this->assertSame('Total number of cases', $view['totalWeights']->vars['label']);

        $form->submit(['weights_0' => 5, 'weights_1' => 10, 'weights_2' => 25, 'totalWeights' => 100]);
        $this->assertTrue($form->isValid());
        $this->assertEquals([5, 10, 25, 60], $form->getData()->allWeights);
    }

    public function testDefaultChanceLabels(): void
    {
        $view = $this->factory->create(PossibilitiesType::class, null, ['outcomes' => 3])->createView();

        $this->assertSame('Occurs in 1 cases', $view['weights_0']->vars['label']);
        $this->assertSame('Occurs in 2 cases', $view['weights_1']->vars['label']);
    }

    #[TestWith([10, 20, 100, true])]
    #[TestWith([0, 100, 100, true])]
    #[TestWith([80, 30, 100, false])]
    #[TestWith([-1, 20, 100, false])]
    #[TestWith([null, 20, 100, false])]
    #[TestWith([10, 20, null, false])]
    #[TestWith([10, 20, 0, false])]
    #[TestWith([10.5, 20.25, 100, true])]
    #[TestWith([80.5, 30.5, 100, false])]
    public function testSubmission(int|float|null $first, int|float|null $second, int|float|null $denominator, bool $valid): void
    {
        $form = $this->factory->create(PossibilitiesType::class, null, ['outcomes' => 3]);
        $form->submit(['weights_0' => $first, 'weights_1' => $second, 'totalWeights' => $denominator]);

        $this->assertSame($valid, $form->isValid());
        $this->assertSame(3, $form->getData()->outcomes);

        if ($valid) {
            $this->assertEquals([$first, $second], $form->getData()->weights);
            $this->assertEquals([$first, $second, $denominator - $first - $second], $form->getData()->allWeights);
        }
    }

    public function testExistingDataAndTampering(): void
    {
        $data = new Possibilities(3, [10, 20, 70], 100);
        $form = $this->factory->create(PossibilitiesType::class, $data, ['outcomes' => 3]);

        $this->assertSame(10, $form->get('weights_0')->getData());
        $this->assertSame(20, $form->get('weights_1')->getData());

        $this->assertContains('possibilities', $form->createView()->vars['block_prefixes']);

        $form->submit(['weights_0' => 10, 'weights_1' => 20, 'totalWeights' => 100, 'outcomes' => 2]);

        $this->assertFalse($form->isValid());
        $this->assertSame(3, $data->outcomes);
    }

    public function testUpdateExistingData(): void
    {
        $data = new Possibilities(3, [10, 20, 70], 100);
        $form = $this->factory->create(PossibilitiesType::class, $data, ['outcomes' => 3]);
        $form->submit(['weights_0' => 25, 'weights_1' => 35, 'totalWeights' => 120]);

        $this->assertTrue($form->isValid());
        $this->assertSame($data, $form->getData());
        $this->assertEquals([25, 35, 60], $data->allWeights);
    }

    public function testInvalidOption(): void
    {
        $this->expectException(ExceptionInterface::class);
        $this->factory->create(PossibilitiesType::class, null, ['outcomes' => 1]);
    }

    public function testObjectValidation(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $this->assertCount(0, $validator->validate(new Possibilities(3, [10, 20], 100)));
        $this->assertCount(0, $validator->validate(new Possibilities(3, [10, 20, 20], 100)));
        $this->assertGreaterThan(0, count($validator->validate(new Possibilities(3, [80, 30], 100))));
        $this->assertGreaterThan(0, count($validator->validate(new Possibilities(3, [10, null], null))));
    }

    public function testWeightConstraints(): void
    {
        $validator = Validation::createValidator();
        $constraint = new ValidPossibilities();
        foreach ([new Possibilities(3, [10, 20], 100), new Possibilities(3, [10, 20, 70], 100)] as $valid) {
            $this->assertCount(0, $validator->validate($valid, $constraint));
        }

        $wrongTotal = new Possibilities(3, [10, 20, 20], 100);
        $wrongTotal->totalWeights = 100;
        foreach ([new Possibilities(3, [80, 30], 100), $wrongTotal] as $invalid) {
            $violations = $validator->validate($invalid, $constraint);
            $this->assertCount(1, $violations);
            $this->assertSame('weights', $violations[0]->getPropertyPath());
            $this->assertSame($constraint->sumMessage, $violations[0]->getMessage());
        }

        $wrongCount = new Possibilities(3, [10, 20], 100);
        $wrongCount->outcomes = 4;
        $violations = $validator->validate($wrongCount, $constraint);
        $this->assertCount(1, $violations);
        $this->assertSame('weights', $violations[0]->getPropertyPath());
        $this->assertSame($constraint->countMessage, $violations[0]->getMessage());
    }
}