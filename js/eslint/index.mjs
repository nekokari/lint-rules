import commentMaxLineLength from './comment-max-line-length.mjs';
import commentMultiLineEndings from './comment-multi-line-endings.mjs';
import commentNoParens from './comment-no-parens.mjs';
import docblockLineEndings from './docblock-line-endings.mjs';
import docblockTextLength from './docblock-text-length.mjs';
import restrictedClassName from './restricted-class-name.mjs';

export { styleFileExportRestrictedSyntax, styleRestrictedSyntax } from './style-restricted-syntax.mjs';

const plugin = {
  meta: {
    name: '@nekokari/lint-rules',
    version: '0.0.1',
  },
  rules: {
    'comment-max-line-length': commentMaxLineLength,
    'comment-multi-line-endings': commentMultiLineEndings,
    'comment-no-parens': commentNoParens,
    'docblock-line-endings': docblockLineEndings,
    'docblock-text-length': docblockTextLength,
    'restricted-class-name': restrictedClassName,
  },
};

export default plugin;
