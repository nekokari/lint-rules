<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\NodeVisitor;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\CallLike;
use PhpParser\NodeVisitorAbstract;

/**
 * PHP 属性内部の呼び出しノードに目印を付与する前処理 visitor である。
 */
final class AttributeContextVisitor extends NodeVisitorAbstract
{
    public const string ATTRIBUTE_NAME = 'nekokariLintRulesInsideAttribute';

    private int $attributeDepth = 0;

    public function enterNode(Node $node): ?Node
    {
        if ($node instanceof Attribute) {
            $this->attributeDepth++;
        }
        if ($this->attributeDepth > 0 && $node instanceof CallLike) {
            $node->setAttribute(self::ATTRIBUTE_NAME, true);
        }

        return null;
    }

    public function leaveNode(Node $node): ?Node
    {
        if ($node instanceof Attribute) {
            $this->attributeDepth--;
        }

        return null;
    }
}
