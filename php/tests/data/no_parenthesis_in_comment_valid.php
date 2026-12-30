<?php

declare(strict_types=1);

/**
 * カッコを含まない説明は適合する。補足は本文に統合するか文を分割する。
 * 例示したい値は docs へ置く。
 *
 * @method static self sample(string $value)
 *
 * @param  Closure(Factory): Messaging  $factory  型表記のカッコは対象外であり、説明部分のカッコは検査する
 * @param  callable(int $x): bool  $callback  説明文である。
 * @return Closure(Factory): Messaging
 */
final class CommentParenthesisPassed
{
    // インラインコメントもカッコを含まない
    public const KIND = 'kind';
}
