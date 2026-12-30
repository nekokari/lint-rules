// className へ渡せる値の形をホワイトリストで判定する ESLint カスタムルール。
// tv の slot 呼び出し結果と透過の className と undefined と null とそれらの三項・論理演算だけを許す。
// slot 呼び出しの引数の中は判定せず class のリテラル禁止は restricted-syntax セレクタが担う。

const WRAPPER_TYPES = new Set([
  'ChainExpression',
  'TSAsExpression',
  'TSNonNullExpression',
  'TSSatisfiesExpression',
  'TSTypeAssertion',
])

// 包みを剥がした式を返す。
const unwrap = (node) => {
  let current = node
  while (WRAPPER_TYPES.has(current.type)) {
    current = current.expression
  }
  return current
}

const isPropsClassName = (node) =>
  node.type === 'MemberExpression' &&
  !node.computed &&
  node.object.type === 'Identifier' &&
  node.object.name === 'props' &&
  node.property.name === 'className'

// 引き数がなしまたはオブジェクトリテラル 1 個だけのとき true を返す。
const takesObjectOnly = (call) =>
  call.arguments.length <= 1 &&
  (call.arguments.length === 0 || call.arguments[0].type === 'ObjectExpression')

// slot 呼び出しの受け手に立ち得る形のとき true を返す。
const isStyleRef = (node) => {
  const current = unwrap(node)
  if (current.type === 'Identifier') {
    return true
  }
  if (current.type === 'MemberExpression') {
    return !current.computed && isStyleRef(current.object)
  }
  if (current.type === 'CallExpression') {
    return takesObjectOnly(current)
  }
  if (current.type === 'ConditionalExpression') {
    return isStyleRef(current.consequent) && isStyleRef(current.alternate)
  }
  return false
}

const isSlotCall = (node) =>
  node.callee.type === 'MemberExpression' &&
  !node.callee.computed &&
  isStyleRef(node.callee.object) &&
  takesObjectOnly(node)

// 値の位置に置ける形のとき true を返す。
const isAllowedValue = (node) => {
  const current = unwrap(node)
  if (current.type === 'Identifier') {
    return current.name === 'className' || current.name === 'undefined'
  }
  if (current.type === 'Literal') {
    return current.value === null
  }
  if (current.type === 'MemberExpression') {
    return isPropsClassName(current)
  }
  if (current.type === 'CallExpression') {
    return isSlotCall(current)
  }
  if (current.type === 'ConditionalExpression') {
    return (
      isAllowedValue(current.consequent) && isAllowedValue(current.alternate)
    )
  }
  if (current.type === 'LogicalExpression') {
    if (current.operator === '&&') {
      return isAllowedValue(current.right)
    }
    return isAllowedValue(current.left) && isAllowedValue(current.right)
  }
  return false
}

/**
 * tv/restricted-class-name ルール。className の値の形を判定する。
 */
const rule = {
  create(context) {
    const { sourceCode } = context
    const reportIfInvalid = (reportNode, expression) => {
      if (isAllowedValue(expression)) {
        return
      }
      context.report({
        data: { shape: sourceCode.getText(expression) },
        messageId: 'restrictedClassName',
        node: reportNode,
      })
    }
    return {
      'JSXAttribute[name.name="className"]': (node) => {
        if (!node.value) {
          context.report({
            data: { shape: sourceCode.getText(node.name) },
            messageId: 'restrictedClassName',
            node,
          })
          return
        }
        const { value } = node
        if (value.type === 'Literal') {
          reportIfInvalid(node, value)
          return
        }
        if (value.type !== 'JSXExpressionContainer') {
          return
        }
        reportIfInvalid(node, value.expression)
      },
      'Property:matches([key.name="className"], [key.value="className"])': (
        node,
      ) => {
        if (node.parent.type !== 'ObjectExpression' || node.computed) {
          return
        }
        reportIfInvalid(node, node.value)
      },
    }
  },
  meta: {
    docs: {
      description:
        'className には tv の slot 呼び出し結果、className、props.className、undefined、null、およびそれらの三項・論理演算だけを渡せる',
    },
    messages: {
      restrictedClassName:
        'className には tv の slot 呼び出し結果、className、props.className、undefined、null、およびそれらの三項・論理演算だけを渡せる。検出した形: {{shape}}。分岐は *.style.ts の variants で選ぶ。',
    },
    schema: [],
    type: 'problem',
  },
}

export default rule
