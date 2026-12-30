// JSDoc の説明文 description 部が複数行のとき、各行が「。」または「.」で終わることを強制する ESLint カスタムルール。
// 文の途中で折り返した docblock を根絶するためのもの。
// 宣言の種別や位置を問わず、説明文が複数行の docblock すべてを対象にする。浮遊 DocBlock も含む。
// 説明文が 1 行の docblock 列挙子のラベル・要約などは折り返しようがないため対象外。
//
// 検査対象は getAllComments が返す構文上の Block コメントのうち /** で始まる JSDoc ブロックだけ。
// 文字列リテラル中の /** はコメントとして解析されないため除外される。
//
// 正規化と打ち切りの仕様はテストで固定する。
// 各行を trim し、行頭の * を 1 つ剥がして再度 trim する。空行は skip し、@ で始まる行に到達したらそのブロックの検査を打ち切る。タグ行以降は対象外。
// 違反はコメントの該当行ごとに個別報告する。

const SENTENCE_ENDINGS = new Set(['。', '.'])

const WHITESPACE_PATTERN = /\s/

// 正規化後のコメント本文がソース行上で始まる列位置を返す。
// 行頭の whitespace を飛ばし、行頭の * を 1 つ剥がして再度 whitespace を飛ばす。
// baseColumn は行位置に足す起点列で、1 行目は /* の 2 文字分を含める。
const commentBodyStartColumn = (rawLine, baseColumn = 0) => {
  let offset = 0
  while (offset < rawLine.length && WHITESPACE_PATTERN.test(rawLine[offset])) {
    offset += 1
  }
  if (rawLine[offset] === '*') {
    offset += 1
    while (
      offset < rawLine.length &&
      WHITESPACE_PATTERN.test(rawLine[offset])
    ) {
      offset += 1
    }
  }
  return baseColumn + offset
}

// docblock 本文 1 行を正規化する。trim し、行頭の * を 1 つ剥がして再度 trim する
const normalizeLine = (rawLine) => {
  let text = rawLine.trim()
  if (text.startsWith('*')) {
    text = text.slice(1).trim()
  }
  return text
}

// docblock 本文を説明文行へ正規化して集める。
// 空行は skip し、@ で始まる行に到達したら打ち切る。タグ行以降は対象外。
const collectProseLines = (comment) => {
  const proseLines = []
  for (const [offset, rawLine] of comment.value.split('\n').entries()) {
    const text = normalizeLine(rawLine)
    if (text === '') {
      continue
    }
    if (text.startsWith('@')) {
      break
    }
    proseLines.push({ offset, rawLine, text })
  }
  return proseLines
}

// 説明文の各行を検査し、文末記号で終わらない行を個別報告する
const reportMissingEndings = (context, comment, proseLines) => {
  for (const { offset, rawLine, text } of proseLines) {
    if (SENTENCE_ENDINGS.has(text.at(-1))) {
      continue
    }
    const line = comment.loc.start.line + offset
    const baseColumn = offset === 0 ? comment.loc.start.column + 2 : 0
    const column = commentBodyStartColumn(rawLine, baseColumn)
    context.report({
      loc: {
        end: { column: column + text.length, line },
        start: { column, line },
      },
      messageId: 'missingSentenceEnd',
    })
  }
}

/**
 * docblock/line-endings ルール。複数行の説明文の各行は「。」または「.」で終える。
 */
const rule = {
  create(context) {
    const { sourceCode } = context
    for (const comment of sourceCode.getAllComments()) {
      if (comment.type !== 'Block' || !comment.value.startsWith('*')) {
        continue
      }
      const proseLines = collectProseLines(comment)
      // 説明文が 1 行の docblock ラベル・要約は折り返しようがないため対象外
      if (proseLines.length > 1) {
        reportMissingEndings(context, comment, proseLines)
      }
    }
    return {}
  },
  meta: {
    docs: {
      description:
        '複数行の JSDoc 説明文の各行は「。」または「.」で終えなければならない。',
    },
    messages: {
      missingSentenceEnd:
        'JSDoc の複数行説明文の各行は「。」または「.」で終えてください。文の途中で折り返さないでください',
    },
    schema: [],
    type: 'suggestion',
  },
}

export default rule
