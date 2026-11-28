<?php
declare(strict_types=1);

namespace LotGD2\Twig;

use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Node;

/**
 *
 */
#[YieldReady]
class OptionalNode extends Node
{
    public function __construct(
        Node $content,
        Node $else,
        int $lineNo
    ) {
        parent::__construct(['content' => $content, 'else' => $else], [], $lineNo);
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->addDebugInfo($this)
            ->write('try {')
            ->subcompile($this->getNode('content'))
            ->write('} catch (\\Exception $e) {')
            ->subcompile($this->getNode('else'))
            ->write('}')
        ;
    }
}