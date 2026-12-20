<?php
declare(strict_types=1);

namespace LotGD2\Twig;

use Dom\HTMLDocument;
use ErrorException;
use Exception;
use LotGD2\Game\Stage\ContextManager;
use Psr\Log\LoggerInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\Parser;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\RuntimeExtensionInterface;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;

class ParseRuntime implements RuntimeExtensionInterface
{
    private Environment $twig;

    public function __construct(
        private LoggerInterface $logger,
        private readonly ContextManager $contextManager,
    ) {
        $this->twig = new Environment(new ArrayLoader([]), ['cache' => false]);
        $this->twig->addExtension(new SandboxExtension(new SecurityPolicy(
            allowedTags: ["if"],
            allowedFilters: ["abs", "round"],
            allowedProperties: [
                "Character" => ["name", "level"],
                "Master" => ["name", "weapon"],
                "Creature" => ["name", "weapon"],
            ],
        )));
    }

    /**
     * @param string $text
     * @param array<string, mixed> $context
     * @param bool $useParagraphs
     * @return string
     */
    public function parse(
        string $text,
        array $context = [],
        bool $useParagraphs = true,
    ): string {
        $text = $this->normalizeLineBreaks($text);
        $context = [... $this->contextManager->getDefaultContext(), ... $context];

        $textParts = explode("\n", $text);
        $parsedText = "";

        $emptyParagraph = false;
        foreach ($textParts as $part) {
            // Remove spaces and tabs from the beginning and end of lines
            $part = trim($part);

            if (strlen($part) === 0) {
                $emptyParagraph = true;
                continue;
            }

            // Add a space
            $part = $part . " ";

            if ($emptyParagraph) {
                $parsedText .= $useParagraphs ? "</p><p>" : "";
                $emptyParagraph = false;
            }

            $parsedText .= $part;
        }

        if ($useParagraphs) {
            $parsedText = "<p>$parsedText</p>";
        }

        try {
            $parsedText = $this->twig->createTemplate($parsedText)->render($context);
            $parsedText = $this->twig->createTemplate($parsedText)->render($context);
            $parsedText = $this->parsePart($parsedText, $context);
        } catch (LoaderError|SyntaxError|RuntimeError $e) {
            $this->logger->warning("Issues parsing scene: {$e->getMessage()}");
        }

        return "<div class='lotgd-parsed'>$parsedText</div>";
    }

    /**
     * @param string $text
     * @param array<string, mixed> $context
     * @return string
     */
    public function parsePart(
        string $text,
        array $context,
    ): string {
        // Remove any html tags
        $text = strip_tags($text, allowed_tags: ["p", "br", "l:voice", "l:highlight", "l:act", "l:quote"]);

        try {
            $document = HTMLDocument::createFromString("<l:root>" . $text . "</l:root>", options: LIBXML_HTML_NOIMPLIED);
        } catch (\Throwable $e) {
            $this->logger->error("Issues parsing scene: {$e->getMessage()}", context: [
                'text' => $text,
            ]);
            return $text;
        }

        foreach ($document->querySelectorAll("*") as $element) {
            // Remove attributes from paragraph
            foreach ($element->getAttributeNames() as $attributeName) {
                if ($element->tagName === "L:VOICE") {
                    if (!in_array($attributeName, ["player"])) {
                        $element->removeAttribute($attributeName);
                    }
                } elseif ($element->tagName === "L:QUOTE") {
                    if (!in_array($attributeName, ["type"])) {
                        $element->removeAttribute($attributeName);
                    }
                } else {
                    $element->removeAttribute($attributeName);
                }
            }
        }

        foreach ($document->querySelectorAll("l\:voice") as $voiceElement) {
            $voiceElement->outerHTML = '“'. $voiceElement->outerHTML. '”';
        }

        foreach ($document->querySelectorAll("l\:quote") as $quoteElement) {
            $quoteElement->outerHTML = match($quoteElement->getAttribute("type")) {
                "double" => '“'. $quoteElement->outerHTML. '”',
                default => '‘'. $quoteElement->outerHTML. '’'
            };
        }

        return $document->firstElementChild->innerHTML;
    }

    public function normalizeLineBreaks(string $text): string
    {
        // Normalize line breaks
        $text = str_replace("\r\n", "\n", $text);
        $text = str_replace("\r", "\n", $text);

        return $text;
    }
}