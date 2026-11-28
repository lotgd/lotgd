<?php
declare(strict_types=1);

namespace LotGD2\Tests\Twig;

use LotGD2\Twig\OptionalNode;
use LotGD2\Twig\OptionalTokenParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;

#[CoversClass(OptionalTokenParser::class)]
#[CoversClass(OptionalNode::class)]
class OptionalTokenParserTest extends TestCase
{
    private function render(string $template): string
    {
        $twig = new Environment(new ArrayLoader(['test' => $template]), ['strict_variables' => true]);
        $twig->addTokenParser(new OptionalTokenParser());
        $twig->addFunction(new TwigFunction('throwException', function (): never {
            throw new \RuntimeException('Function failed');
        }));

        return trim($twig->render('test'));
    }

    public function testRendersOptionalBodyWhenThereIsNoError(): void
    {
        $template = /* @lang Twig */ <<<'TWIG'
            {% optional %}
              No error
            {% else %}
              This does not get displayed
            {% endoptional %}
            TWIG;

        $this->assertSame('No error', $this->render($template));
    }

    public function testRendersElseWhenOptionalBodyRaisesAnError(): void
    {
        $template = /* @lang Twig */ <<<'TWIG'
            {% optional %}
              {{ unknownVariableShouldCauseError }}
            {% else %}
              This does does get displayed
            {% endoptional %}
            TWIG;

        $this->assertSame('This does does get displayed', $this->render($template));
    }

    public function testRenderIfNestedAnotherRender(): void
    {
        $template = /* @lang Twig */ <<<'TWIG'
            {% optional %}
                {% if 3 > 2 %}
                    This gets displayed
                {% else %}
                    This else does not
                {% endif %}
            {% else %}
                This also not
            {% endoptional %}
            TWIG;

        $this->assertSame('This gets displayed', $this->render($template));
    }

    public function testRendersElseWhenFunctionThrowsAnException(): void
    {
        $template = /* @lang Twig */ <<<'TWIG'
            {% optional %}
                {{ throwException() }}
            {% else %}
                Function failed
            {% endoptional %}
            TWIG;

        $this->assertSame('Function failed', $this->render($template));
    }
}