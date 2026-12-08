<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows spreading a ternary with an empty array branch to leave out items.
 */
final class NoConditionalEmptyArraySpread extends BaseRule
{
    public function getDefinition(): RuleDefinition
    {
        return $this->define(
            'no-conditional-empty-array-spread',
            'Disallows conditional empty array spreads.',
            [NodeKind::VariadicArrayElement],
        );
    }

    public function lint(LintContext $context): void
    {
        $children = $context->getChildren();
        $value = $this->unwrap($context, $children[count($children) - 1]);

        if ($value->kind !== NodeKind::Conditional) {
            return;
        }

        foreach (array_slice($context->file->getChildren($value), 1) as $branch) {
            $text = (string)preg_replace('/\s+/', '', $context->file->getText($branch));

            if ($text === '[]' || $text === 'array()') {
                $this->report(
                    $context,
                    $context->node->span,
                    'This conditional spread hides an omitted item behind an empty array. Build the array, then add the item only when present.',
                );

                return;
            }
        }
    }
}
