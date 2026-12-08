<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows comments that explain individual lines. Tool directives are allowed.
 */
final class NoInlineComments extends BaseRule
{
    private const DIRECTIVE = '/^(\/\/|#|\/\*)\s*(@mago-|@phpstan-|@noinspection|@codeCoverageIgnore|phpcs:|#?(end)?region\b)/';

    public function getDefinition(): RuleDefinition
    {
        return $this->define('no-inline-comments', 'Disallows comments on individual lines.', [NodeKind::Program]);
    }

    public function lint(LintContext $context): void
    {
        foreach ($context->file->getTrivia() as $trivia) {
            if ($trivia->kind === TriviaKind::DocBlockComment) {
                continue;
            }

            if (preg_match(self::DIRECTIVE, $context->file->getText($trivia->span)) === 1) {
                continue;
            }

            $this->report(
                $context,
                $trivia->span,
                'Avoid comments that explain individual lines. Make the code self-explanatory, or describe the function, class or file with a docblock.',
            );
        }
    }
}
