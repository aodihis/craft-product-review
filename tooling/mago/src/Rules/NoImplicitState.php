<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows `global`, static local variables and static properties.
 */
final class NoImplicitState extends BaseRule
{
    public function getDefinition(): RuleDefinition
    {
        return $this->define(
            'no-implicit-state',
            'Disallows mutable state shared between calls.',
            [NodeKind::Global, NodeKind::Static, NodeKind::PlainProperty],
        );
    }

    public function lint(LintContext $context): void
    {
        $isInstanceProperty =
            $context->node->kind === NodeKind::PlainProperty
            && preg_match('/^[^$=]*\bstatic\b/', $context->getText()) !== 1;

        if ($isInstanceProperty) {
            return;
        }

        $this->report(
            $context,
            $context->node->span,
            'This is implicit shared state. Use a constant, or hold the state in an object or pass it as a parameter.',
        );
    }
}
