<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows casting the result of another cast, the PHP form of chained type assertions.
 */
final class NoChainedCasts extends BaseRule
{
    private const CAST = '/^\(\s*(int|integer|bool|boolean|float|double|real|string|array|object)\s*\)/i';

    public function getDefinition(): RuleDefinition
    {
        return $this->define('no-chained-casts', 'Disallows chained type casts.', [NodeKind::UnaryPrefix]);
    }

    public function lint(LintContext $context): void
    {
        if (!$this->isCast($context, $context->node)) {
            return;
        }

        $children = $context->getChildren();
        $operand = $children[count($children) - 1];

        if ($this->isCast($context, $this->unwrap($context, $operand))) {
            $this->report(
                $context,
                $context->node->span,
                'This cast chain discards type information. Keep the precise type, or parse the input where it enters.',
            );
        }
    }

    private function isCast(LintContext $context, Node $node): bool
    {
        return $node->kind === NodeKind::UnaryPrefix && preg_match(self::CAST, $context->file->getText($node)) === 1;
    }
}
