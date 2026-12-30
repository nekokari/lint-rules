<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use Nekokari\LintRules\PHPStan\NodeVisitor\AttributeContextVisitor;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\If_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final class NoFunctionCallInConditionOrArgumentRule implements Rule
{
    /**
     * @param list<string> $excludedPaths
     * @param list<string> $allowedFunctions
     * @param list<string> $functionExistsAllowedSuffixes
     */
    public function __construct(
        private array $excludedPaths = ['/tests/', '/config/', '/routes/'],
        private array $allowedFunctions = ['__'],
        private array $functionExistsAllowedSuffixes = ['app/Helpers/helpers.php'],
        private string $docReference = 'docs/rules/api-conventions.md',
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isExcluded = $this->isExcludedFile($file);
        if ($isExcluded) {
            return [];
        }
        $allowFunctionExists = $this->isFunctionExistsAllowedFile($file);

        if ($node instanceof If_) {
            return $this->checkConditions($node, $allowFunctionExists);
        }
        if ($node instanceof CallLike) {
            $isInsideAttribute = $node->getAttribute(AttributeContextVisitor::ATTRIBUTE_NAME) === true;
            if ($isInsideAttribute) {
                return [];
            }

            return $this->checkArguments($node, $allowFunctionExists);
        }

        return [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkConditions(If_ $node, bool $allowFunctionExists): array
    {
        $errors = [];
        $conditions = [$node->cond];
        foreach ($node->elseifs as $elseif) {
            $conditions[] = $elseif->cond;
        }

        $message = sprintf(
            '条件式の中で関数を直接実行しないでください。事前に変数へ代入してから比較してください(%s「禁止事項」参照)。',
            $this->docReference,
        );
        foreach ($conditions as $condition) {
            $hasCall = $this->containsCall($condition, $allowFunctionExists);
            if (! $hasCall) {
                continue;
            }
            $line = $condition->getStartLine();
            $errors[] = $this->buildError($message, $line);
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkArguments(CallLike $node, bool $allowFunctionExists): array
    {
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $errors = [];
        $message = sprintf(
            '関数呼び出し・new の引数の中で関数を直接実行しないでください。事前に変数へ代入してから渡してください(%s「禁止事項」参照)。',
            $this->docReference,
        );
        foreach ($node->getArgs() as $arg) {
            $argValue = $arg->value;
            $hasCall = $this->containsCall($argValue, $allowFunctionExists);
            if (! $hasCall) {
                continue;
            }
            $line = $arg->getStartLine();
            $errors[] = $this->buildError($message, $line);
        }

        return $errors;
    }

    private function isExcludedFile(string $file): bool
    {
        foreach ($this->excludedPaths as $directory) {
            $isMatch = str_contains($file, $directory);
            if ($isMatch) {
                return true;
            }
        }

        return false;
    }

    private function isFunctionExistsAllowedFile(string $file): bool
    {
        foreach ($this->functionExistsAllowedSuffixes as $suffix) {
            $isMatch = str_ends_with($file, $suffix);
            if ($isMatch) {
                return true;
            }
        }

        return false;
    }

    private function containsCall(Node $node, bool $allowFunctionExists): bool
    {
        if ($node instanceof CallLike) {
            $isAllowed = $this->isAllowedFunctionCall($node, $allowFunctionExists);
            if (! $isAllowed) {
                return true;
            }
            $isFirstClassCallable = $node->isFirstClassCallable();
            if ($isFirstClassCallable) {
                return false;
            }
            // 許可関数自身は違反ではないがその引数内の呼び出しは走査を継続する。
            foreach ($node->getArgs() as $arg) {
                $hasCallInArg = $this->containsCall($arg->value, $allowFunctionExists);
                if ($hasCallInArg) {
                    return true;
                }
            }

            return false;
        }
        if ($node instanceof Closure || $node instanceof ArrowFunction) {
            return false;
        }
        foreach ($node->getSubNodeNames() as $name) {
            $subNode = $node->{$name};
            if ($subNode instanceof Node) {
                $hasCall = $this->containsCall($subNode, $allowFunctionExists);
                if ($hasCall) {
                    return true;
                }
            }
            $isArray = is_array($subNode);
            if (! $isArray) {
                continue;
            }
            foreach ($subNode as $item) {
                if (! $item instanceof Node) {
                    continue;
                }
                $hasCallInItem = $this->containsCall($item, $allowFunctionExists);
                if ($hasCallInItem) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isAllowedFunctionCall(CallLike $node, bool $allowFunctionExists): bool
    {
        if (! $node instanceof FuncCall || ! $node->name instanceof Name) {
            return false;
        }

        $functionName = $node->name->toString();
        $normalizedName = strtolower($functionName);
        if ($normalizedName === 'function_exists') {
            return $allowFunctionExists;
        }

        foreach ($this->allowedFunctions as $allowedFunction) {
            $normalizedAllowed = strtolower($allowedFunction);
            if ($normalizedName === $normalizedAllowed) {
                return true;
            }
        }

        return false;
    }

    private function buildError(string $message, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('style.noCallInConditionOrArgument')
            ->line($line)
            ->build();
    }
}
