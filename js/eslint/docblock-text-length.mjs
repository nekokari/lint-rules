// JSDoc の説明文が 100 文字を超えたら報告する ESLint カスタムルール。
// 検査対象は getAllComments が返す Block コメントのうち /** で始まる JSDoc だけ。
// 説明文は各行を trim し、行頭の * を 1 つ剥がして再度 trim した文字列を連結して数える。
// 空行は skip し、@ で始まるタグ行に到達したら打ち切る。タグ行以降は対象外。
// 違反は docblock の開始行に 1 件だけ報告する。

const MAX_DESCRIPTION_LENGTH = 100

// docblock 本文 1 行を正規化する。trim し、行頭の * を 1 つ剥がして再度 trim する
const normalizeLine = (rawLine) => {
  let text = rawLine.trim()
  if (text.startsWith('*')) {
    text = text.slice(1).trim()
  }
  return text
}

// 説明文を 1 つの文字列へ結合する。空行は skip し、@ で始まる行で打ち切る
const collectDescription = (comment) => {
  let description = ''
  for (const rawLine of comment.value.split('\n')) {
    const text = normalizeLine(rawLine)
    if (text === '') {
      continue
    }
    if (text.startsWith('@')) {
      break
    }
    description += text
  }
  return description
}

/**
 * docblock/text-length ルール。JSDoc の説明文は 100 文字以内に収める。
 */
const rule = {
  create(context) {
    const { sourceCode } = context
    const { maxLength = MAX_DESCRIPTION_LENGTH } = context.options[0] ?? {}
    for (const comment of sourceCode.getAllComments()) {
      if (comment.type !== 'Block' || !comment.value.startsWith('*')) {
        continue
      }
      const description = collectDescription(comment)
      if (description.length === 0) {
        continue
      }
      if (description.length > maxLength) {
        context.report({
          data: { maxLength: String(maxLength) },
          loc: comment.loc.start,
          messageId: 'tooLong',
        })
      }
    }
    return {}
  },
  meta: {
    docs: {
      description:
        'JSDoc の説明文は 100 文字以内にしなければならない。最大長は maxLength オプションで変更できる。',
    },
    messages: {
      tooLong:
        'JSDoc の説明文は {{maxLength}} 文字以内にしてください。詳細は docs へ、責務が多ければ関数を分割してください',
    },
    schema: [
      {
        type: 'object',
        properties: {
          maxLength: { type: 'integer', minimum: 1 },
        },
        additionalProperties: false,
      },
    ],
    type: 'suggestion',
  },
}

export default rule
