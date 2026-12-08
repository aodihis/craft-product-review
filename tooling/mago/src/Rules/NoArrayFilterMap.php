<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\CallExpression;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows `array_map()` and `array_filter()` applied directly to each other's result.
 */
final class NoArrayFilterMap extends BaseRule
{
    public function getDefinition(): RuleDefinition
    {
        return $this->define(
            'no-array-filter-map',
            'Disallows adjacent filter and map passes.',
            [NodeKind::FunctionCall],
        );
    }

    public function lint(LintContext $context): void
    {
        $call = CallExpression::fromNode($context->file, $context->node);
        $outer = $this->name($context, $call);

        if ($outer !== 'array_map' && $outer !== 'array_filter') {
            return;
        }

        $argument = $call->arguments[$outer === 'array_map' ? 1 : 0] ?? null;
        $inner = $argument === null ? null : CallExpression::fromExpression($context->file, $argument->value);
        $expected = $outer === 'array_map' ? 'array_filter' : 'array_map';

        if ($inner !== null && $inner->isFunction() && $this->name($context, $inner) === $expected) {
            $this->report(
                $context,
                $context->node->span,
                "Avoid consecutive `{$expected}()` and `{$outer}()` passes. Use a single loop that filters and transforms.",
            );
        }
    }

    private function name(LintContext $context, CallExpression $call): string
    {
        return strtolower(ltrim((string)$call->getName($context->file), '\\'));
    }
}
