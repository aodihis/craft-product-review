<?php

declare(strict_types=1);

namespace ProductReview\Mago\Rules;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Syntax\NodeKind;
use ProductReview\Mago\BaseRule;

/**
 * Disallows prose docblocks on variables, properties and constants. Type-only tags are allowed.
 */
final class NoVariableComments extends BaseRule
{
    private const MODIFIERS = '(?:(?:public|protected|private|static|readonly|final|var)(?:\(set\))?\s+)';
    private const CONSTANT = '/^' . self::MODIFIERS . '*const\s/';
    private const PROPERTY = '/^' . self::MODIFIERS . '+(?:[?\\\\\w|&()]+\s+)?\$\w+/';
    private const VARIABLE = '/^\$\w+\s*=(?![=>])(?!\s*(?:static\s+)?(?:function|fn)\b)/';

    public function getDefinition(): RuleDefinition
    {
        return $this->define('no-variable-comments', 'Disallows documenting variables.', [NodeKind::Program]);
    }

    public function lint(LintContext $context): void
    {
        foreach ($this->docblocks($context) as $docblock) {
            if ($this->descriptionWords($context->file->getText($docblock->span)) === 0) {
                continue;
            }

            $code = $this->codeAfter($context, $docblock->span);
            $documentsValue =
                preg_match(self::CONSTANT, $code) === 1
                || preg_match(self::PROPERTY, $code) === 1
                || preg_match(self::VARIABLE, $code) === 1;

            if ($documentsValue) {
                $this->report(
                    $context,
                    $docblock->span,
                    'Do not document a variable, property or constant. Give it a clear name, or describe it in the docblock of the class or function that uses it.',
                );
            }
        }
    }
}
