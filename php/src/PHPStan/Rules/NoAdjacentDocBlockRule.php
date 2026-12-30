<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final class NoAdjacentDocBlockRule implements Rule
{
    /**
     * @var list<class-string<Node>>
     */
    private const array TARGET_NODE_CLASSES = [
        Class_::class,
        Interface_::class,
        Trait_::class,
        Enum_::class,
        EnumCase::class,
        ClassMethod::class,
        Function_::class,
        Property::class,
        ClassConst::class,
    ];

    public function __construct(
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
        $isTargetNode = in_array($node::class, self::TARGET_NODE_CLASSES, true);
        if (! $isTargetNode) {
            return [];
        }

        $comments = $node->getComments();
        $docBlocks = array_filter(
            $comments,
            static fn (Comment $comment): bool => $comment instanceof Doc,
        );
        $docBlockCount = count($docBlocks);
        if ($docBlockCount < 2) {
            return [];
        }

        $message = sprintf(
            '複数の PHPDoc ブロックが連続しています。PHP は最後の PHPDoc のみを宣言に紐付けるため、'
                .'前のブロックの説明文は無視されます。説明文と @ タグを 1 つの PHPDoc ブロックに統合してください'
                .'(%s「禁止事項」参照)。',
            $this->docReference,
        );
        $startLine = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('docBlock.adjacentDocBlocks')
                ->line($startLine)
                ->build(),
        ];
    }
}
