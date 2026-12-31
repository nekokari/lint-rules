// コメント行が 120 文字を超えたら報告する ESLint カスタムルール。
// 検査対象はすべてのコメントが占める各行の生ソース行で、コード行は対象外。
// 同じ行が複数コメントにまたがる場合は行番号で重複排除して 1 回だけ報告する。

const MAX_COMMENT_LINE_LENGTH = 120

/**
 * comment/max-line-length ルール。コメント行は 120 文字以内に収める。
 */
const rule = {
  create(context) {
    const { sourceCode } = context
    const { maxLength = MAX_COMMENT_LINE_LENGTH } = context.options[0] ?? {}
    const reportedLines = new Set()
    for (const comment of sourceCode.getAllComments()) {
      const {
        loc: {
          end: { line: endLine },
          start: { line: startLine },
        },
      } = comment
      for (let line = startLine; line <= endLine; line += 1) {
        if (reportedLines.has(line)) {
          continue
        }
        const rawLine = sourceCode.lines[line - 1]
        if (rawLine.length > maxLength) {
          reportedLines.add(line)
          context.report({
            data: { maxLength: String(maxLength) },
            loc: {
              end: { column: rawLine.length, line },
              start: { column: 0, line },
            },
            messageId: 'tooLong',
          })
        }
      }
    }
    return {}
  },
  meta: {
    docs: {
      description:
        'コメント行は 120 文字以内にしなければならない。最大長は maxLength オプションで変更できる。',
    },
    messages: {
      tooLong:
        'コメント行は {{maxLength}} 文字以内にしてください。長い文は文を分割してください',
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
