<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Expr>
 */
final class NoTimezoneConversionInRepositoryRule implements Rule
{
    private const array DISALLOWED_METHOD_CALLS = [
        'setTimezone',
        'shiftTimezone',
        'utc',
    ];

    private const array DISALLOWED_STATIC_METHODS = [
        'parse',
        'createFromFormat',
    ];

    private const array CARBON_CLASSES = [
        'Carbon\\Carbon',
        'Carbon\\CarbonImmutable',
        'Illuminate\\Support\\Carbon',
    ];

    /**
     * @var array<string, true>
     */
    private array $reportedCalls = [];

    private ?string $currentFile = null;

    /**
     * @param list<string> $repositoryDirs
     */
    public function __construct(
        private readonly array $repositoryDirs = ['/app/Repositories/'],
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        if ($this->currentFile !== $file) {
            $this->currentFile = $file;
            $this->reportedCalls = [];
        }
        $isTarget = $this->isRepositoryFile($file);
        if (! $isTarget) {
            return [];
        }

        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            return $this->processMethodCall($node);
        }

        if ($node instanceof StaticCall) {
            return $this->processStaticCall($node, $scope);
        }

        return [];
    }

    private function isRepositoryFile(string $file): bool
    {
        foreach ($this->repositoryDirs as $repositoryDir) {
            $matches = str_contains($file, $repositoryDir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processMethodCall(MethodCall|NullsafeMethodCall $node): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }
        $methodName = $node->name->toString();
        $isDisallowed = in_array($methodName, self::DISALLOWED_METHOD_CALLS, true);
        if (! $isDisallowed) {
            return [];
        }
        $reportKey = $node->getStartLine().':'.$methodName;
        $isReported = array_key_exists($reportKey, $this->reportedCalls);
        if ($isReported) {
            return [];
        }
        $this->reportedCalls[$reportKey] = true;
        $error = $this->buildError('->'.$methodName.'()', $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processStaticCall(StaticCall $node, Scope $scope): array
    {
        if (! $node->class instanceof Name) {
            return [];
        }
        if (! $node->name instanceof Identifier) {
            return [];
        }
        $className = $scope->resolveName($node->class);
        $isCarbonClass = in_array($className, self::CARBON_CLASSES, true);
        if (! $isCarbonClass) {
            return [];
        }
        $methodName = $node->name->toString();
        $isDisallowed = in_array($methodName, self::DISALLOWED_STATIC_METHODS, true);
        if (! $isDisallowed) {
            return [];
        }
        $error = $this->buildError('Carbon::'.$methodName.'()', $node);

        return [$error];
    }

    private function buildError(string $call, Expr $node): IdentifierRuleError
    {
        $message = 'Repository 内での '.$call.' による日時のタイムゾーン変換・日時文字列のパースは禁止されています。'
            .'Application / Domain Service で UTC に揃えてから Repository へ渡してください。';

        $startLine = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('repository.timezoneConversion')
            ->line($startLine)
            ->build();
    }
}
