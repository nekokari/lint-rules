import { describe, it } from 'node:test';
import { RuleTester } from 'eslint';
import { parser } from 'typescript-eslint';
import restrictedClassName from '../eslint/restricted-class-name.mjs';

// RuleTester のテスト登録を node:test に繋ぐ。
RuleTester.describe = describe;
RuleTester.it = it;
RuleTester.itOnly = it.only;

const ruleTester = new RuleTester({
  languageOptions: {
    ecmaVersion: 'latest',
    parser,
    parserOptions: { ecmaFeatures: { jsx: true } },
    sourceType: 'module',
  },
});

describe('restricted class name', () => {
  ruleTester.run('restricted-class-name', restrictedClassName, {
    invalid: [
      {
        code: `<div className="p-2" />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={'p-2'} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: '<div className={`p-2`} />',
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={classNames} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={styles.root} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={CLASS_MAP[status]} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={styles?.root} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={['a', 'b'].join(' ')} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={getClass()} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={cn(style.a(), className)} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={isActive ? 'p-2' : style.root()} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={isActive && 'p-2'} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={cls ?? style.root()} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `<div className={isActive ? MAP.a : style.root()} />`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `const value = { className: 'p-2' }`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: `const value = { className: cls }`,
        errors: [{ messageId: 'restrictedClassName' }],
      },
    ],
    valid: [
      {
        code: `<div className={style.root()} />`,
      },
      {
        code: `<div className={style.root({ class: className })} />`,
      },
      {
        code: `<div className={style.root({ class: 'p-2' })} />`,
      },
      {
        code: `<div className={style.root({ align: align ?? 'left' })} />`,
      },
      {
        code: `<div className={className} />`,
      },
      {
        code: `<div className={props.className} />`,
      },
      {
        code: `<div className={isActive ? style.active() : style.idle()} />`,
      },
      {
        code: `<div className={isActive ? style.active() : undefined} />`,
      },
      {
        code: `<div className={isActive ? style.active() : null} />`,
      },
      {
        code: `<div className={isActive && style.active()} />`,
      },
      {
        code: `<div className={props.className ?? style.root()} />`,
      },
      {
        code: `<div className={(done ? doneStyle : pendingStyle).checkStatus()} />`,
      },
      {
        code: `<div className={stylesCheckbox({ native: true }).root({ class: className })} />`,
      },
      {
        code: `<div className={style.root()!} />`,
      },
      {
        code: `const value = { className }`,
      },
      {
        code: `const value = { className: props.className }`,
      },
      {
        code: `const { className: cls } = props`,
      },
    ],
  })
})

// messageId と data の形も検証する。
describe('restricted-class-name with message assertions', () => {
ruleTester.run('restricted-class-name', restrictedClassName, {
  invalid: [
    {
      code: '<div className="p-2" />',
      errors: [{ data: { shape: '"p-2"' }, messageId: 'restrictedClassName' }],
    },
    {
      code: "<div className={'p-2'} />",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: `<div className={\`p-2 \${width}\`} />`,
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={classNames} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={item.className} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={styles.root} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={CLASS_MAP[status]} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={styles?.root} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: "<div className={['a', 'b'].join(' ')} />",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={getClass()} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={styles.root(cls)} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={(styles.a ?? styles.b).root()} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={cn(styles.a(), className)} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: "<div className={isActive ? 'p-2' : styles.root()} />",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: "<div className={isActive ? styles.root() : 'p-2'} />",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: "<div className={isActive && 'p-2'} />",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={cls ?? styles.root()} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={props.className || cls} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: '<div className={isActive ? MAP.a : styles.root()} />',
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: "const value = { className: 'p-2' }",
      errors: [{ messageId: 'restrictedClassName' }],
    },
    {
      code: 'const value = { className: cls }',
      errors: [{ data: { shape: 'cls' }, messageId: 'restrictedClassName' }],
    },
  ],
  valid: [
    {
      code: '<div className={styles.root()} />',
    },
    {
      code: '<div className={styles.root({ class: className })} />',
    },
    {
      code: "<div className={styles.root({ class: 'p-2' })} />",
    },
    {
      code: "<div className={styles.root({ align: align ?? 'left' })} />",
    },
    {
      code: '<div className={className} />',
    },
    {
      code: '<div className={props.className} />',
    },
    {
      code: '<div className={isActive ? styles.active() : styles.idle()} />',
    },
    {
      code: '<div className={isActive ? styles.active() : undefined} />',
    },
    {
      code: '<div className={isActive ? styles.active() : null} />',
    },
    {
      code: '<div className={isActive && styles.active()} />',
    },
    {
      code: '<div className={props.className ?? styles.root()} />',
    },
    {
      code: '<div className={(done ? doneStyle : pendingStyle).checkStatus()} />',
    },
    {
      code: '<div className={stylesCheckbox({ native: true }).root({ class: className })} />',
    },
    {
      code: '<div className={styles.root()!} />',
    },
    {
      code: '<div className={styles.root() as string} />',
    },
    {
      code: '<div className={styles.root() satisfies string} />',
    },
    {
      code: '<div className={styles.root?.()} />',
    },
    {
      code: 'const value = { className }',
    },
    {
      code: 'const value = { className: props.className }',
    },
    {
      code: 'const { className: cls } = props',
    },
  ],
})
});

describe('restricted-class-name static keys and valueless attribute', () => {
  ruleTester.run('restricted-class-name static keys', restrictedClassName, {
    invalid: [
      {
        code: "const value = { 'className': 'p-2' }",
        errors: [{ messageId: 'restrictedClassName' }],
      },
      {
        code: '<div className />',
        errors: [{ messageId: 'restrictedClassName' }],
      },
    ],
    valid: [
      {
        code: "const value = { [className]: 'p-2' }",
      },
      {
        code: '<div className={className} />',
      },
      {
        code: "const value = { 'className': className }",
      },
    ],
  })
})
