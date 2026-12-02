<?php
declare(strict_types=1);

namespace LotGD2\Tests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

use function LotGD2\cumSum;

#[CoversFunction('LotGD2\cumSum')]
class FunctionsTest extends TestCase
{
    #[TestWith([[], []])]
    #[TestWith([[5], [5]])]
    #[TestWith([[1, 2, 3], [1, 3, 6]])]
    #[TestWith([[0, -2, 2, -3], [0, -2, 0, -3]])]
    #[TestWith([[0.5, 1, -0.25], [0.5, 1.5, 1.25]])]
    public function testCumSum(array $input, array $expected): void
    {
        $this->assertSame($expected, cumSum($input));
    }
}