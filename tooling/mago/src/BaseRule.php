<?php

declare(strict_types=1);

namespace ProductReview\Mago;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\Trivia;
use Mago\Sdk\Syntax\TriviaKind;

/**
 * Shared registration and syntax helpers for the project's rules.
 */
abstract class BaseRule implements Rule
{
    /**
     * @param list<NodeKind> $targets
     */
    protected function define(string $code, string $description, array $targets): RuleDefinition
    {
        return new RuleDefinition(
            code: "prorev/{$code}",
            name: $code,
            description: $description,
            defaultLevel: Level::Error,
            defaultEnabled: true,
            targets: $targets,
        );
    }

    protected function report(LintContext $context, Span $span, string $message): void
    {
        $context->report(Issue::new($message, $span));
    }

    /**
     * Strips the expression and parenthesis wrappers around a node.
     */
    protected function unwrap(LintContext $context, Node $node): Node
    {
        while ($node->kind === NodeKind::Expression || $node->kind === NodeKind::Parenthesized) {
            $children = $context->file->getChildren($node);

            if ($children === []) {
                break;
            }

            $node = $children[0];
        }

        return $node;
    }

    /**
     * @return list<Trivia>
     */
    protected function docblocks(LintContext $context): array
    {
        return array_values(array_filter(
            $context->file->getTrivia(),
            static fn(Trivia $trivia): bool => $trivia->kind === TriviaKind::DocBlockComment,
        ));
    }

    /**
     * Counts the description words of a docblock, stopping at the first tag.
     */
    protected function descriptionWords(string $docblock): int
    {
        $description = [];

        $lines = preg_split('/\R/', substr($docblock, 3, -2));

        foreach ($lines === false ? [] : $lines as $line) {
            $text = trim((string)preg_replace('/^\s*\*?\s?/', '', $line));

            if (preg_match('/^@\w/', $text) === 1) {
                break;
            }

            $description[] = $text;
        }

        $words = preg_split('/\s+/', implode(' ', $description), -1, PREG_SPLIT_NO_EMPTY);
        $matches = preg_grep('/[\p{L}\p{N}]/u', $words === false ? [] : $words);

        return $matches === false ? 0 : count($matches);
    }

    /**
     * Returns the code that follows a comment, without leading whitespace and attributes.
     */
    protected function codeAfter(LintContext $context, Span $span): string
    {
        return (string)preg_replace('/^(\s|#\[[^\]]*\])+/', '', substr($context->file->contents, $span->end, 400));
    }
}
