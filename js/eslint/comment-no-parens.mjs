// コメント内のカッコを検出する ESLint ルール。

const DIRECTIVE_LINE = /^\s*(?:eslint-|@ts-|@flow)/;
const TYPE_ANNOTATION_START = /@(?:param|returns?|type|var|throws)[ \t]*\{/;
const URL_PATTERN = /https?:\/\/\S+/g;
const CODE_SPAN_PATTERN = /(?<!`)(`+)(?!`)[\s\S]*?(?<!`)\1(?!`)/g;

const maskTypeAnnotation = (text) =>
  text
    .split('\n')
    .map((line) => {
      const match = TYPE_ANNOTATION_START.exec(line);
      if (match === null) {
        return line;
      }
      const start = match.index + match[0].length - 1;
      let depth = 0;
      let end = -1;
      for (let index = start; index < line.length; index += 1) {
        if (line[index] === '{') {
          depth += 1;
        } else if (line[index] === '}') {
          depth -= 1;
          if (depth === 0) {
            end = index;
            break;
          }
        }
      }
      if (end === -1) {
        return line;
      }
      return line.slice(0, start) + ' '.repeat(end - start + 1) + line.slice(end + 1);
    })
    .join('\n');

const maskComment = (text, { allowCodeSpans, allowUrls, allowDirectives }) => {
  let masked = text;
  if (allowDirectives) {
    masked = masked
      .split('\n')
      .map((line) => (DIRECTIVE_LINE.test(line) ? ' '.repeat(line.length) : line))
      .join('\n');
    masked = maskTypeAnnotation(masked);
  }
  if (allowCodeSpans) {
    masked = masked.replace(CODE_SPAN_PATTERN, (span) => span.replace(/[^\n\r]/g, ' '));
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
            const parenMatch = /[()（）]/.exec(line);
            if (parenMatch !== null) {
              const baseColumn = index === 0 ? comment.loc.start.column + 2 : 0;
              context.report({
                node: comment,
                messageId: 'noParens',
                loc: {
                  start: {
                    line: comment.loc.start.line + index,
                    column: baseColumn + parenMatch.index,
                  },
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
