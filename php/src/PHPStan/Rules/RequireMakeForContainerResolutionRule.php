<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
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
final readonly class RequireMakeForContainerResolutionRule implements Rule
{
    private const string APP_FACADE_CLASS = 'Illuminate\\Support\\Facades\\App';

    /**
     * @param list<string> $allowedFileSuffixes
     */
    public function __construct(
        private array $allowedFileSuffixes = ['app/Helpers/helpers.php'],
        private string $docReference = 'docs/rules/api-conventions.md',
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
        $isTarget = $this->isContainerResolutionCall($node, $scope);
        if (! $isTarget) {
            return [];
        }
        $file = $scope->getFile();
        $isAllowedFile = $this->isAllowedFile($file);
        if ($isAllowedFile) {
            return [];
        }

        $line = $node->getStartLine();
        $message = sprintf(
            'コンテナからの型解決に app() / resolve() / App::make() の引数付き呼び出しは使用できません。'
                .'make(Class::class) を使ってください(%s 参照)。',
            $this->docReference,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('container.useMakeHelper')
                ->line($line)
                ->build(),
        ];
    }

    private function isAllowedFile(string $file): bool
    {
        foreach ($this->allowedFileSuffixes as $suffix) {
            $matches = str_ends_with($file, $suffix);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isContainerResolutionCall(Expr $node, Scope $scope): bool
    {
        if ($node instanceof FuncCall) {
            if (! $node->name instanceof Name) {
                return false;
            }
            $functionName = $scope->resolveName($node->name);
            $isContainerFunction = in_array($functionName, ['app', 'resolve'], true);
            $isFirstClassCallable = $node->isFirstClassCallable();
            if ($isFirstClassCallable) {
                return false;
            }
            $hasArgs = $node->getArgs() !== [];

            return $isContainerFunction && $hasArgs;
        }

        if ($node instanceof StaticCall) {
            if (! $node->class instanceof Name || ! $node->name instanceof Identifier) {
                return false;
            }
            $className = $scope->resolveName($node->class);
            $isAppFacade = $className === self::APP_FACADE_CLASS;
            $isMake = $node->name->toString() === 'make';
            $isFirstClassCallable = $node->isFirstClassCallable();
            if ($isFirstClassCallable) {
                return false;
            }
            $hasArgs = $node->getArgs() !== [];

            return $isAppFacade && $isMake && $hasArgs;
        }

        return false;
    }
}
