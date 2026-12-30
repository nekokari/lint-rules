<?php

declare(strict_types=1);

/**
 * カッコ付きの説明は違反になる (補足を書いている)。
 * この行もカッコ（全角）を含むため違反になる。
 * カッコを含まない行は適合する。
 *
 * @method static self sample(string $value)
 */
final class CommentParenthesisMissing
{
    // DocBlock の * @method 行のみ対象外。インラインコメントに置いた // @method は検出対象になる
    // @method static self sample(string $value)

    // インラインコメントのカッコ (ここも違反)
    public const KIND = 'kind';

    /**
     * タグ行もカッコを検査する。
     *
     * @param  string  $value  説明にカッコ (括弧書き) があるため違反になる
     */
    public function handle(string $value): void {}
}

trait CommentParenthesisMissingTrait
{
    /**
     * trait メソッドの DocBlock も token 抽出で検査対象(補足を書いている)
     */
    public function traitMethod(): void {}
}

$parenInClosure = function (): void {
    // クロージャ内部のインラインコメント (ここも違反)
};

/**
 * クロージャ型のタグ行の検査。
 *
 * @param Closure($x): bool $cb 型表記の残りのカッコが違反になる
 */
final class ScratchClosureTypeDocBlock {}
