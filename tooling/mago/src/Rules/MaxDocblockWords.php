<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Limits docblock descriptions to 50 words, or 15 on interfaces and enums.
 */
final class MaxDocblockWords extends BaseRule
{
    private const MAX = 50;
    private const MAX_TYPE = 15;

    public function getDefinition(): RuleDefinition
    {
        return $this->define('max-docblock-words', 'Limits the length of a docblock description.', [NodeKind::Program]);
    }

    public function lint(LintContext $context): void
    {
        foreach ($this->docblocks($context) as $docblock) {
            $isType = preg_match('/^(interface|enum)\s/', $this->codeAfter($context, $docblock->span)) === 1;
            $max = $isType ? self::MAX_TYPE : self::MAX;
            $count = $this->descriptionWords($context->file->getText($docblock->span));

            if ($count > $max) {
                $this->report(
                    $context,
                    $docblock->span,
                    "This docblock description has {$count} words; the limit is {$max}. Keep the invariants and drop implementation details, history and scenarios.",
                );
            }
        }
    }
}
