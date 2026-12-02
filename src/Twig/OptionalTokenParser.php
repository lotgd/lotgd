<?php
declare(strict_types=1);

namespace LotGD2\Twig;

use Twig\Error\SyntaxError;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

class OptionalTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): OptionalNode
    {
        $parser = $this->parser;
        $lineNo = $token->getLine();
        $stream = $parser->getStream();

        // Expects {% optional %} to end
        $stream->expect(Token::BLOCK_END_TYPE);
        $content = $parser->subparse([$this, "decideIfElse"]);

        if ($stream->next()->getValue() !== "else") {
            throw new SyntaxError("Expected 'else' keyword after optional", $token->getLine(), $stream->getSourceContext());
        }

        $stream->expect(Token::BLOCK_END_TYPE);
        $else = $parser->subparse([$this, "decideOfEnd"]);

        if ($stream->next()->getValue() !== "endoptional") { // @phpstan-ignore notIdentical.alwaysTrue
            throw new SyntaxError("Expected 'endoptional' keyword after else", $token->getLine(), $stream->getSourceContext());
        }

        $stream->expect(Token::BLOCK_END_TYPE); // @phpstan-ignore deadCode.unreachable

        return new OptionalNode($content, $else, $lineNo);
    }

    public function decideIfElse(Token $token): bool
    {
        return $token->test(["else"]);
    }

    public function decideOfEnd(Token $token): bool
    {
        return $token->test(["endoptional"]);
    }

    public function getTag(): string
    {
        return "optional";
    }
}