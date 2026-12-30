// 2 行以上連続する // コメントの各行が「。」または「.」で終わることを強制する ESLint カスタムルール。
// 行番号が隣接する Line コメントを 1 つの run としてまとめ、run が 2 行以上のときだけ検査する。
// 空行やコード行で分断された run と 1 行だけの // は対象外。終端記号で終わらない行を 1 件ずつ報告する。

const SENTENCE_ENDINGS = new Set(['。', '.'])

// run を検査し、本文が空でなく終端記号で終わらない行を 1 件ずつ報告する
const reportRun = (context, run) => {
  if (run.length < 2) {
    return
  }
  for (const comment of run) {
    const text = comment.value.trim()
    if (text === '') {
      continue
    }
    if (SENTENCE_ENDINGS.has(text.at(-1))) {
      continue
    }
    context.report({
      loc: comment.loc.start,
      messageId: 'missingSentenceEnd',
    })
  }
}

/**
 * comment/multi-line-endings ルール。2 行以上連続する // コメントの各行は「。」または「.」で終える。
 */
const rule = {
  create(context) {
    const { sourceCode } = context
    const lineComments = sourceCode
      .getAllComments()
      .filter((comment) => comment.type === 'Line')
    let run = []
    for (const comment of lineComments) {
      const previous = run.at(-1)
      if (previous && previous.loc.end.line + 1 === comment.loc.start.line) {
        run.push(comment)
        continue
      }
      reportRun(context, run)
      run = [comment]
    }
    reportRun(context, run)
    return {}
  },
  meta: {
    docs: {
      description:
        '2 行以上連続する // コメントの各行は「。」または「.」で終えなければならない。',
    },
    messages: {
      missingSentenceEnd:
        '連続する行コメントの各行は「。」または「.」で終えてください。文の途中で折り返さないでください',
    },
    schema: [],
    type: 'suggestion',
  },
}

export default rule
