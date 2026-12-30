<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<CallLike>
 */
final readonly class NoTimezoneArgumentInCarbonCreationRule implements Rule
{
    private const array CARBON_CLASSES = [
        'Carbon\\Carbon',
        'Carbon\\CarbonImmutable',
        'Illuminate\\Support\\Carbon',
    ];

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classNode = null;
        if ($node instanceof StaticCall) {
            $isParseCall = $node->name instanceof Identifier
                && $node->name->toString() === 'parse';
            if ($isParseCall && $node->class instanceof Name) {
                $classNode = $node->class;
            }
        }
        if ($node instanceof New_ && $node->class instanceof Name) {
            $classNode = $node->class;
        }
        if (! $classNode instanceof Name) {
            return [];
        }

        $className = $scope->resolveName($classNode);
        $isCarbonClass = in_array($className, self::CARBON_CLASSES, true);
        if (! $isCarbonClass) {
            return [];
        }

        return $this->checkTimezoneArguments($node);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkTimezoneArguments(CallLike $node): array
    {
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }
        $args = $node->getArgs();
        foreach ($args as $position => $arg) {
            $argumentName = $arg->name?->toString();
            $isNamedTimezone = $argumentName === 'timezone';
            $isSecondOrLaterPositional = $arg->name === null && $position >= 1;
            if ($isNamedTimezone || $isSecondOrLaterPositional) {
                $message = 'Carbon::parse() / new Carbon にタイムゾーン引数を渡さないでください。'
                    .'naive な日時文字列をタイムゾーン付きで解釈するときは ->shiftTimezone() を使ってください';
                $line = $node->getStartLine();

                return [
                    RuleErrorBuilder::message($message)
                        ->identifier('datetime.noTimezoneArgumentInCarbonCreation')
                        ->line($line)
                        ->build(),
                ];
            }
        }

        return [];
    }
}
