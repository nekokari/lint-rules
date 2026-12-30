import commentNoParens from './comment-no-parens.mjs';

const plugin = {
  meta: {
    name: '@nekokari/lint-rules',
    version: '1.0.0',
  },
  rules: {
    'comment-no-parens': commentNoParens,
  },
};

export default plugin;
