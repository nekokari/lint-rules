// コメント内のカッコを検出する ESLint ルール。

const DIRECTIVE_LINE = /^\s*(?:eslint-|@ts-|@flow)/;
const TYPE_TAG = /@(param|returns?|type|var|throws)\b[^\n]*$/gm;
const URL_PATTERN = /https?:\/\/\S+/g;
const CODE_SPAN_PATTERN = /(?<!`)(`+)(?!`)[\s\S]*?(?<!`)\1(?!`)/g;

const maskTypeBraces = (text) =>
  text.replace(TYPE_TAG, (tagLine) => {
    let result = '';
    let depth = 0;
    for (const character of tagLine) {
      if (character === '{') {
        depth += 1;
      }
      result += depth > 0 ? ' ' : character;
      if (character === '}' && depth > 0) {
        depth -= 1;
      }
    }
    return result;
  });

const maskComment = (text, { allowCodeSpans, allowUrls, allowDirectives }) => {
  let masked = text;
  if (allowDirectives) {
    masked = masked
      .split('\n')
      .map((line) => (DIRECTIVE_LINE.test(line) ? ' '.repeat(line.length) : line))
      .join('\n');
    masked = maskTypeBraces(masked);
  }
  if (allowCodeSpans) {
    masked = masked.replace(CODE_SPAN_PATTERN, (span) => ' '.repeat(span.length));
  }
  if (allowUrls) {
    masked = masked.replace(URL_PATTERN, (url) => ' '.repeat(url.length));
  }
  return masked;
};

const commentNoParens = {
  meta: {
    type: 'suggestion',
    docs: {
      description: 'コメント内にカッコの文字を書かせない',
      recommended: false,
    },
    schema: [
      {
        type: 'object',
        properties: {
          allowCodeSpans: { type: 'boolean' },
          allowUrls: { type: 'boolean' },
          allowDirectives: { type: 'boolean' },
        },
        additionalProperties: false,
      },
    ],
    messages: {
      noParens: 'コメント内にカッコの文字は書けません。補足はカッコを使わず本文に統合するか、文を分割してください',
    },
  },
  create(context) {
    const {
      allowCodeSpans = false,
      allowUrls = false,
      allowDirectives = true,
    } = context.options[0] ?? {};
    const options = { allowCodeSpans, allowUrls, allowDirectives };

    return {
      Program() {
        for (const comment of context.sourceCode.getAllComments()) {
          const masked = maskComment(comment.value, options);
          masked.split('\n').forEach((line, index) => {
            if (/[()（）]/.test(line)) {
              context.report({
                node: comment,
                messageId: 'noParens',
                loc: {
                  start: { line: comment.loc.start.line + index, column: comment.loc.start.column },
                },
              });
            }
          });
        }
      },
    };
  },
};

export default commentNoParens;
