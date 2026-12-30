// tv の slot・variant のクラス値を tailwind-merge の classGroups で 8 カテゴリへ分類する ESLint カスタムルール。
// 固定カテゴリ順の配列へ整列し、80 字超の単一文字列を配列へ分割する。autofix 付きで対象は *.style.ts。
// 分類エンジンは tailwind-merge の公開 API getDefaultConfig の classGroups を同期利用してグループ ID を解決する。

import { getDefaultConfig, mergeConfigs, validators } from 'tailwind-merge'

/** 1 配列要素の上限文字数。Biome の lineWidth に揃える */
const MAX_LENGTH = 80

/** カテゴリの固定順 */
const CATEGORY_ORDER = [
  'layout',
  'sizing',
  'spacing',
  'surface',
  'typography',
  'motion',
  'variants',
  'other',
]

/** 状態系の variant プレフィックスの固定順の値 */
const VARIANT_BUCKET_STATE = 0

/** 属性系の variant プレフィックスの固定順の値 */
const VARIANT_BUCKET_ATTRIBUTE = 1

/** メディア・ブレークポイント系の variant プレフィックスの固定順の値 */
const VARIANT_BUCKET_MEDIA = 2

/** メディア・ブレークポイント系とみなす variant プレフィックス */
const MEDIA_VARIANT_PREFIXES = new Set([
  '2xl',
  'contrast-less',
  'contrast-more',
  'forced-colors',
  'landscape',
  'lg',
  'md',
  'motion-reduce',
  'motion-safe',
  'portrait',
  'print',
  'sm',
  'supports',
  'xl',
])

// tailwind-merge の classGroups をカテゴリへ対応させる表。
// 表に無いグループは categoryOfGroupId が mask 系を surface、残りを other へ振る。
const CATEGORY_GROUP_IDS = {
  layout: [
    'position',
    'inset',
    'inset-x',
    'inset-y',
    'start',
    'end',
    'inset-bs',
    'inset-be',
    'top',
    'right',
    'bottom',
    'left',
    'z',
    'display',
    'sr',
    'float',
    'clear',
    'isolation',
    'object-fit',
    'object-position',
    'overflow',
    'overflow-x',
    'overflow-y',
    'overscroll',
    'overscroll-x',
    'overscroll-y',
    'flex',
    'flex-direction',
    'flex-wrap',
    'grow',
    'shrink',
    'basis',
    'order',
    'grid-cols',
    'grid-rows',
    'grid-flow',
    'col-start-end',
    'col-start',
    'col-end',
    'row-start-end',
    'row-start',
    'row-end',
    'auto-cols',
    'auto-rows',
    'justify-content',
    'justify-items',
    'justify-self',
    'align-content',
    'align-items',
    'align-self',
    'place-content',
    'place-items',
    'place-self',
    'columns',
    'break-after',
    'break-before',
    'break-inside',
    'box',
    'box-decoration',
    'visibility',
    'table-layout',
    'border-collapse',
    'border-spacing',
    'border-spacing-x',
    'border-spacing-y',
    'caption',
    'container-type',
    'container-named',
  ],
  motion: [
    'transition',
    'transition-behavior',
    'duration',
    'ease',
    'delay',
    'animate',
    'backface',
    'perspective',
    'perspective-origin',
    'rotate',
    'rotate-x',
    'rotate-y',
    'rotate-z',
    'scale',
    'scale-x',
    'scale-y',
    'scale-z',
    'scale-3d',
    'skew',
    'skew-x',
    'skew-y',
    'transform',
    'transform-origin',
    'transform-style',
    'translate',
    'translate-x',
    'translate-y',
    'translate-z',
    'translate-none',
    'zoom',
    'cursor',
    'select',
    'pointer-events',
    'resize',
    'scroll-behavior',
    'scrollbar-thumb-color',
    'scrollbar-track-color',
    'scrollbar-gutter',
    'scrollbar-w',
    'scroll-m',
    'scroll-mx',
    'scroll-my',
    'scroll-ms',
    'scroll-me',
    'scroll-mbs',
    'scroll-mbe',
    'scroll-mt',
    'scroll-mr',
    'scroll-mb',
    'scroll-ml',
    'scroll-p',
    'scroll-px',
    'scroll-py',
    'scroll-ps',
    'scroll-pe',
    'scroll-pbs',
    'scroll-pbe',
    'scroll-pt',
    'scroll-pr',
    'scroll-pb',
    'scroll-pl',
    'snap-align',
    'snap-stop',
    'snap-type',
    'snap-strictness',
    'touch',
    'touch-x',
    'touch-y',
    'touch-pz',
    'will-change',
    'appearance',
  ],
  sizing: [
    'w',
    'min-w',
    'max-w',
    'h',
    'min-h',
    'max-h',
    'size',
    'inline-size',
    'min-inline-size',
    'max-inline-size',
    'block-size',
    'min-block-size',
    'max-block-size',
    'aspect',
    'container',
  ],
  spacing: [
    'p',
    'px',
    'py',
    'ps',
    'pe',
    'pbs',
    'pbe',
    'pt',
    'pr',
    'pb',
    'pl',
    'm',
    'mx',
    'my',
    'ms',
    'me',
    'mbs',
    'mbe',
    'mt',
    'mr',
    'mb',
    'ml',
    'gap',
    'gap-x',
    'gap-y',
    'space-x',
    'space-x-reverse',
    'space-y',
    'space-y-reverse',
  ],
  surface: [
    'rounded',
    'rounded-s',
    'rounded-e',
    'rounded-t',
    'rounded-r',
    'rounded-b',
    'rounded-l',
    'rounded-ss',
    'rounded-se',
    'rounded-ee',
    'rounded-es',
    'rounded-tl',
    'rounded-tr',
    'rounded-br',
    'rounded-bl',
    'border-w',
    'border-w-x',
    'border-w-y',
    'border-w-s',
    'border-w-e',
    'border-w-bs',
    'border-w-be',
    'border-w-t',
    'border-w-r',
    'border-w-b',
    'border-w-l',
    'border-style',
    'border-color',
    'border-color-x',
    'border-color-y',
    'border-color-s',
    'border-color-e',
    'border-color-bs',
    'border-color-be',
    'border-color-t',
    'border-color-r',
    'border-color-b',
    'border-color-l',
    'divide-x',
    'divide-x-reverse',
    'divide-y',
    'divide-y-reverse',
    'divide-style',
    'divide-color',
    'bg-attachment',
    'bg-clip',
    'bg-origin',
    'bg-position',
    'bg-repeat',
    'bg-size',
    'bg-image',
    'bg-color',
    'gradient-from',
    'gradient-via',
    'gradient-to',
    'gradient-from-pos',
    'gradient-via-pos',
    'gradient-to-pos',
    'outline-style',
    'outline-offset',
    'outline-w',
    'outline-color',
    'shadow',
    'shadow-color',
    'inset-shadow',
    'inset-shadow-color',
    'ring-w',
    'ring-w-inset',
    'ring-color',
    'ring-offset-w',
    'ring-offset-color',
    'inset-ring-w',
    'inset-ring-color',
    'text-shadow',
    'text-shadow-color',
    'opacity',
    'mix-blend',
    'bg-blend',
    'mask-clip',
    'mask-composite',
    'mask-image',
    'mask-mode',
    'mask-origin',
    'mask-position',
    'mask-repeat',
    'mask-size',
    'mask-type',
    'filter',
    'blur',
    'brightness',
    'contrast',
    'drop-shadow',
    'drop-shadow-color',
    'grayscale',
    'hue-rotate',
    'invert',
    'saturate',
    'sepia',
    'backdrop-filter',
    'backdrop-blur',
    'backdrop-brightness',
    'backdrop-contrast',
    'backdrop-grayscale',
    'backdrop-hue-rotate',
    'backdrop-invert',
    'backdrop-opacity',
    'backdrop-saturate',
    'backdrop-sepia',
    'accent',
    'caret-color',
    'fill',
    'stroke',
    'stroke-w',
  ],
  typography: [
    'font-size',
    'font-smoothing',
    'font-style',
    'font-weight',
    'font-stretch',
    'font-family',
    'font-features',
    'fvn-normal',
    'fvn-ordinal',
    'fvn-slashed-zero',
    'fvn-figure',
    'fvn-spacing',
    'fvn-fraction',
    'tracking',
    'line-clamp',
    'leading',
    'list-image',
    'list-style-position',
    'list-style-type',
    'text-alignment',
    'placeholder-color',
    'text-color',
    'text-decoration',
    'text-decoration-style',
    'text-decoration-thickness',
    'text-decoration-color',
    'underline-offset',
    'text-transform',
    'text-overflow',
    'text-wrap',
    'indent',
    'whitespace',
    'break',
    'wrap',
    'hyphens',
    'content',
    'tab-size',
    'vertical-align',
  ],
}

/** グループ ID からカテゴリを引く表 */
const GROUP_ID_TO_CATEGORY = new Map()

for (const [category, groupIds] of Object.entries(CATEGORY_GROUP_IDS)) {
  for (const group of groupIds) {
    GROUP_ID_TO_CATEGORY.set(group, category)
  }
}

// グループ ID のカテゴリを返す。
// 表に無いマスク系派生は surface、それ以外の未登録は other へ落とす。
const categoryOfGroupId = (groupId) => {
  const mapped = GROUP_ID_TO_CATEGORY.get(groupId)
  if (mapped) {
    return mapped
  }
  if (groupId.startsWith('mask-')) {
    return 'surface'
  }
  return 'other'
}

/** tailwind-merge のクラスパートの区切り文字 */
const CLASS_PART_SEPARATOR = '-'

// spacingAny が true のときだけ任意の spacing 値を spacing として分類する。
// 既定では getDefaultConfig をそのまま使うため、既定テーマに無い独自トークンは other へ落ちて安定分類される。
const buildTailwindMergeConfig = (spacingAny) =>
  spacingAny
    ? mergeConfigs(getDefaultConfig(), {
        extend: { theme: { spacing: [validators.isAny] } },
      })
    : getDefaultConfig()

/**
 * テーマ取得関数か判定する
 * @param value 判定対象の値
 * @returns テーマ取得関数のとき true
 */
const isThemeGetter = (value) =>
  typeof value === 'function' && value.isThemeGetter === true

/**
 * クラストライのノードを作る
 * @returns 空のクラストライのノード
 */
const createClassPartObject = () => ({
  classGroupId: undefined,
  nextPart: new Map(),
  validators: [],
})

/**
 * クラストライの指定パスのノードを取得し、無ければ作る
 * @param classPartObject 起点のノード
 * @param path ハイフン区切りのクラストパートのパス
 * @returns パスの末尾のノード
 */
const getPart = (classPartObject, path) => {
  let current = classPartObject
  for (const part of path.split(CLASS_PART_SEPARATOR)) {
    let next = current.nextPart.get(part)
    if (!next) {
      next = createClassPartObject()
      current.nextPart.set(part, next)
    }
    current = next
  }
  return current
}

// クラス定義の配列をクラストライへ登録する。
// tailwind-merge の processClassesRecursively と同じ手順でテーマ取得関数も展開する。
const processClassDefinitions = (
  definitions,
  classPartObject,
  classGroupId,
  theme,
) => {
  for (const definition of definitions) {
    if (typeof definition === 'string') {
      const target =
        definition === ''
          ? classPartObject
          : getPart(classPartObject, definition)
      target.classGroupId = classGroupId
    } else if (typeof definition === 'function') {
      if (isThemeGetter(definition)) {
        processClassDefinitions(
          definition(theme),
          classPartObject,
          classGroupId,
          theme,
        )
      } else {
        classPartObject.validators.push({ classGroupId, validator: definition })
      }
    } else {
      for (const [key, value] of Object.entries(definition)) {
        processClassDefinitions(
          value,
          getPart(classPartObject, key),
          classGroupId,
          theme,
        )
      }
    }
  }
}

/** spacingAny ごとのクラストライのキャッシュ */
const classMapCache = new Map()

// tailwind-merge の classGroups 全体からクラストライを構築する。spacingAny ごとに 1 回だけ作る。
const getClassMap = (spacingAny) => {
  const cacheKey = spacingAny ? 'spacing-any' : 'default'
  const cached = classMapCache.get(cacheKey)
  if (cached) {
    return cached
  }
  const tailwindMergeConfig = buildTailwindMergeConfig(spacingAny)
  const classMap = createClassPartObject()
  for (const [classGroupId, definitions] of Object.entries(
    tailwindMergeConfig.classGroups,
  )) {
    processClassDefinitions(
      definitions,
      classMap,
      classGroupId,
      tailwindMergeConfig.theme,
    )
  }
  classMapCache.set(cacheKey, classMap)
  return classMap
}

// クラストライをたどってクラスパート列のグループ ID を解決する。
// tailwind-merge の getGroupRecursive と同じ手順でバリデータも試す。
const resolveGroupIdRecursive = (classParts, startIndex, classPartObject) => {
  if (classParts.length === startIndex) {
    return classPartObject.classGroupId
  }
  const next = classPartObject.nextPart.get(classParts[startIndex])
  if (next) {
    const result = resolveGroupIdRecursive(classParts, startIndex + 1, next)
    if (result) {
      return result
    }
  }
  const classRest = classParts.slice(startIndex).join(CLASS_PART_SEPARATOR)
  for (const { classGroupId, validator } of classPartObject.validators) {
    if (validator(classRest)) {
      return classGroupId
    }
  }
  return undefined
}

// variant プレフィックスと / 修飾子を除いた基底クラスのグループ ID を解決する。
// tailwind-merge の getClassGroupId と同じ手順で先頭ハイフンの負値は空パートを読み飛ばす。
const resolveBaseGroupId = (baseClassName, classMap) => {
  if (baseClassName.startsWith('[') && baseClassName.endsWith(']')) {
    return undefined
  }
  const classParts = baseClassName.split(CLASS_PART_SEPARATOR)
  const startIndex = classParts[0] === '' && classParts.length > 1 ? 1 : 0
  return resolveGroupIdRecursive(classParts, startIndex, classMap)
}

// トークンを variant プレフィックスと基底クラスへ分解する。
// tailwind-merge の parseClassName と同じ手順で括弧内の区切りは無視する。
const parseToken = (token) => {
  const modifiers = []
  let bracketDepth = 0
  let parenDepth = 0
  let modifierStart = 0
  let postfixModifierPosition
  for (let index = 0; index < token.length; index++) {
    const character = token[index]
    if (bracketDepth === 0 && parenDepth === 0) {
      if (character === ':') {
        modifiers.push(token.slice(modifierStart, index))
        modifierStart = index + 1
        continue
      }
      if (character === '/') {
        postfixModifierPosition = index
      }
    }
    if (character === '[') {
      bracketDepth++
    } else if (character === ']') {
      bracketDepth--
    } else if (character === '(') {
      parenDepth++
    } else if (character === ')') {
      parenDepth--
    }
  }
  const hasPostfix =
    postfixModifierPosition !== undefined &&
    postfixModifierPosition > modifierStart
  const baseClassName = hasPostfix
    ? token.slice(modifierStart, postfixModifierPosition)
    : token.slice(modifierStart)
  return { baseClassName, modifiers }
}

// variant プレフィックスの固定順のための分類値を返す。
// data・aria は属性系、@ と min・max とメディア集合はメディア系、残りは状態系。
const variantBucketOf = (prefix, mediaVariantPrefixes) => {
  if (prefix.startsWith('data-') || prefix.startsWith('aria-')) {
    return VARIANT_BUCKET_ATTRIBUTE
  }
  if (
    prefix.startsWith('@') ||
    prefix.startsWith('min-') ||
    prefix.startsWith('max-') ||
    mediaVariantPrefixes.has(prefix)
  ) {
    return VARIANT_BUCKET_MEDIA
  }
  return VARIANT_BUCKET_STATE
}

// 重要度マーカーを取り除いた分類用の文字列を返す。元のトークン文字列は出力用にそのまま残す。
const stripImportantMarker = (text) => text.replace(/^!/, '').replace(/!$/, '')

// トークンのカテゴリを返す。
// variant 付きはプレフィックス単位の独立グループで、分類値とプレフィックスを含むキー。
const categoryOfToken = (token, classMap, mediaVariantPrefixes) => {
  const { baseClassName, modifiers } = parseToken(stripImportantMarker(token))
  if (modifiers.length > 0) {
    const prefix = modifiers.join(':')
    return `variants\0${variantBucketOf(prefix, mediaVariantPrefixes)}\0${prefix}`
  }
  const groupId = resolveBaseGroupId(baseClassName, classMap)
  if (groupId === undefined) {
    return 'other'
  }
  return categoryOfGroupId(groupId)
}

// トークンをグループ化する順序を返す。
// カテゴリ固定順のあと variants は状態系・属性系・メディア系の順で辞書揃えする。
const groupSortKeyOf = (key) => {
  if (key.startsWith('variants\0')) {
    const variantsIndex = CATEGORY_ORDER.indexOf('variants')
    return [variantsIndex, key]
  }
  return [CATEGORY_ORDER.indexOf(key), '']
}

// トークン列を固定カテゴリ順と 80 字以内の連続配列要素へ整列させる。
// 入力の相対順を保ち、同カテゴリで 80 字を超えたら要素を分割する。
const toCanonicalElements = (tokens, classMap, mediaVariantPrefixes) => {
  const groups = new Map()
  for (const token of tokens) {
    const key = categoryOfToken(token, classMap, mediaVariantPrefixes)
    const group = groups.get(key)
    if (group) {
      group.push(token)
    } else {
      groups.set(key, [token])
    }
  }
  const keys = [...groups.keys()].sort((a, b) => {
    const [categoryA, tieBreakA] = groupSortKeyOf(a)
    const [categoryB, tieBreakB] = groupSortKeyOf(b)
    const categoryOrder = categoryA - categoryB
    if (categoryOrder !== 0) {
      return categoryOrder
    }
    if (tieBreakA < tieBreakB) {
      return -1
    }
    if (tieBreakA > tieBreakB) {
      return 1
    }
    return 0
  })
  const elements = []
  for (const key of keys) {
    let current = []
    let currentLength = 0
    for (const token of groups.get(key)) {
      const nextLength =
        current.length === 0 ? token.length : currentLength + 1 + token.length
      if (current.length > 0 && nextLength > MAX_LENGTH) {
        elements.push(current.join(' '))
        current = [token]
        currentLength = token.length
      } else {
        current.push(token)
        currentLength = nextLength
      }
    }
    if (current.length > 0) {
      elements.push(current.join(' '))
    }
  }
  return elements
}

/** tv オブジェクト引数でオブジェクトと文字列の両方を取れるクラス値のキー */
const STRING_OR_OBJECT_KEYS = new Set(['base', 'slots'])

/** compoundVariants の各要素でクラス値を持つキー */
const COMPOUND_CLASS_KEYS = new Set(['class', 'className'])

/**
 * プロパティのキー名を返す
 * @param property プロパティノード
 * @returns キー名。取得できないとき undefined
 */
const getPropertyName = (property) => {
  if (property.type === 'Property') {
    if (!property.computed && property.key.type === 'Identifier') {
      return property.key.name
    }
    if (
      property.key.type === 'Literal' &&
      typeof property.key.value === 'string'
    ) {
      return property.key.value
    }
  }
  return undefined
}

// 文字列リテラルと補間のないテンプレートリテラルから静的なクラス文字列を取り出す。
// 補間を含むテンプレートリテラルとそれ以外の式は undefined を返す。
const getStaticClassText = (node) => {
  if (node?.type === 'Literal' && typeof node.value === 'string') {
    return node.value
  }
  if (
    node?.type === 'TemplateLiteral' &&
    node.expressions.length === 0 &&
    typeof node.quasis[0].value.cooked === 'string'
  ) {
    return node.quasis[0].value.cooked
  }
  return undefined
}

/**
 * Biome の quoteStyle single と同じ選択で文字列リテラルを組み立て pnpm fix を 1 回で収める。
 * @param text 文字列の内容
 * @returns 引用符で囲んだリテラル。内容に少ない方の引用符を選び同数なら単一引用符にする。
 */
const formatStringLiteral = (text) => {
  const singleQuotes = (text.match(/'/gu) ?? []).length
  const doubleQuotes = (text.match(/"/gu) ?? []).length
  const quote = doubleQuotes < singleQuotes ? '"' : "'"
  let result = ''
  for (const char of text) {
    if (char === '\\' || char === quote) {
      result += `\\${char}`
    } else if (char < ' ') {
      result += `\\u${char.codePointAt(0).toString(16).padStart(4, '0')}`
    } else {
      result += char
    }
  }
  return `${quote}${result}${quote}`
}

/**
 * tv 呼び出しのクラス値を検査するルール本体。
 * @param context ESLint のルールコンテキスト
 * @returns AST のビジター
 * @remarks base・slots・variants・compoundVariants 配下のクラス値だけを見る。defaultVariants など通常のキーは対象外とする。
 */
const createRule = (context) => {
  const { sourceCode } = context
  const {
    spacingAny = false,
    extraMediaVariantPrefixes = [],
  } = context.options[0] ?? {}
  const classMap = getClassMap(spacingAny)
  const mediaVariantPrefixes = new Set([
    ...MEDIA_VARIANT_PREFIXES,
    ...extraMediaVariantPrefixes,
  ])

  // クラス値ノードの配列表現を組み立てる。
  // インラインで 80 字に収まる場合は Biome の整形結果に合わせて 1 行で返す。
  const renderArrayText = (elements, property) => {
    const quoted = elements.map((element) => formatStringLiteral(element))
    const inlineText = `[${quoted.join(', ')}]`
    const lineIndex = property.loc.start.line - 1
    const lineText = sourceCode.lines[lineIndex]
    const indent = lineText.slice(
      0,
      lineText.length - lineText.trimStart().length,
    )
    const keyName = getPropertyName(property)
    const keyText = property.key.type === 'Literal' ? property.key.raw : keyName
    const inlineLine = `${indent}${keyText}: ${inlineText},`
    if (inlineLine.length <= MAX_LENGTH) {
      return inlineText
    }
    const innerIndent = `${indent}  `
    const itemLines = quoted.map((item) => `${innerIndent}${item},\n`).join('')
    return `[\n${itemLines}${indent}]`
  }

  // 修飾子の並びだけが異なる同じグループのトークンを含むときは autofix で順序を変えると残るクラスが変わるため修正しない。
  const hasModifierOrderConflict = (tokens) => {
    const seenByGroup = new Map()
    for (const token of tokens) {
      const { baseClassName, modifiers } = parseToken(
        stripImportantMarker(token),
      )
      if (modifiers.length === 0) {
        continue
      }
      const groupId = resolveBaseGroupId(baseClassName, classMap)
      if (groupId === undefined) {
        continue
      }
      const key = `${[...modifiers].sort().join(':')}\0${groupId}`
      const existing = seenByGroup.get(key)
      if (existing !== undefined && existing !== token) {
        return true
      }
      seenByGroup.set(key, token)
    }
    return false
  }

  // トークン列の要素境界が固定カテゴリ順と一致するか検査する。
  // 配列内にコメントがあるときは設計意図を消さないため自動修正せず報告だけする。
  const checkTokens = (sequences, reportNode, property, hasComments) => {
    const tokens = sequences.flat()
    if (tokens.length === 0) {
      return
    }
    const current = sequences.map((sequence) => sequence.join(' '))
    const canonical = toCanonicalElements(tokens, classMap, mediaVariantPrefixes)
    const isCanonical =
      current.length === canonical.length &&
      current.every((element, index) => element === canonical[index])
    if (isCanonical) {
      return
    }
    context.report({
      fix:
        hasComments || hasModifierOrderConflict(tokens)
          ? undefined
          : (fixer) =>
              fixer.replaceText(reportNode, renderArrayText(canonical, property)),
      messageId: hasComments ? 'groupedWithComments' : 'grouped',
      node: reportNode,
    })
  }

  // 単一文字列を検査する。80 字以下は整形対象外でそのまま許容する
  const checkStringTokens = (tokens, reportNode, property) => {
    const text = tokens.join(' ')
    if (text.length <= MAX_LENGTH) {
      return
    }
    const canonical = toCanonicalElements(tokens, classMap, mediaVariantPrefixes)
    context.report({
      data: { length: String(text.length) },
      fix: hasModifierOrderConflict(tokens)
        ? undefined
        : (fixer) =>
            fixer.replaceText(reportNode, renderArrayText(canonical, property)),
      messageId: 'long',
      node: reportNode,
    })
  }

  // クラス値ノードを検査する。文字列・配列・slot マップのオブジェクトを扱う
  const checkClassValue = (value, property) => {
    const staticText = getStaticClassText(value)
    if (staticText !== undefined) {
      checkStringTokens(staticText.trim().split(/\s+/u), value, property)
      return
    }
    if (value.type === 'ArrayExpression') {
      const hasComments = sourceCode.getCommentsInside(value).length > 0
      const sequences = []
      for (const element of value.elements) {
        const elementText = getStaticClassText(element)
        if (elementText === undefined) {
          return
        }
        sequences.push(elementText.trim().split(/\s+/u))
      }
      checkTokens(sequences, value, property, hasComments)
      return
    }
    if (value.type === 'ObjectExpression') {
      for (const propertyValue of value.properties) {
        if (propertyValue.type === 'Property') {
          checkClassValue(propertyValue.value, propertyValue)
        }
      }
    }
  }

  // variants の variant 値のオブジェクト配下のクラス値を検査する
  const checkVariantProperty = (variantProperty) => {
    if (variantProperty.type !== 'Property') {
      return
    }
    if (variantProperty.value.type !== 'ObjectExpression') {
      return
    }
    for (const variantValueProperty of variantProperty.value.properties) {
      if (variantValueProperty.type === 'Property') {
        checkClassValue(variantValueProperty.value, variantValueProperty)
      }
    }
  }

  // compoundVariants の各要素の class・className を検査する
  const checkCompoundVariantEntry = (entry) => {
    if (entry === null || entry.type !== 'ObjectExpression') {
      return
    }
    for (const entryProperty of entry.properties) {
      if (
        entryProperty.type === 'Property' &&
        COMPOUND_CLASS_KEYS.has(getPropertyName(entryProperty))
      ) {
        checkClassValue(entryProperty.value, entryProperty)
      }
    }
  }

  return {
    CallExpression: (node) => {
      if (node.callee.type !== 'Identifier' || node.callee.name !== 'tv') {
        return
      }
      const [options] = node.arguments
      if (options?.type !== 'ObjectExpression') {
        return
      }
      for (const property of options.properties) {
        if (property.type !== 'Property') {
          continue
        }
        const key = getPropertyName(property)
        if (STRING_OR_OBJECT_KEYS.has(key)) {
          if (property.value.type === 'ObjectExpression') {
            for (const slotProperty of property.value.properties) {
              if (slotProperty.type === 'Property') {
                checkClassValue(slotProperty.value, slotProperty)
              }
            }
          } else {
            checkClassValue(property.value, property)
          }
        } else if (key === 'variants') {
          if (property.value.type !== 'ObjectExpression') {
            continue
          }
          for (const variantProperty of property.value.properties) {
            checkVariantProperty(variantProperty)
          }
        } else if (key === 'compoundVariants') {
          if (property.value.type !== 'ArrayExpression') {
            continue
          }
          for (const entry of property.value.elements) {
            checkCompoundVariantEntry(entry)
          }
        }
      }
    },
  }
}

/**
 * tv/enforce-class-groups ルール。tv のクラス値を 8 カテゴリ固定順へ整列させる。
 */
const rule = {
  create: createRule,
  meta: {
    docs: {
      description:
        'tv の slot・variant のクラス値を tailwind-merge の classGroups で 8 カテゴリへ分類し、固定カテゴリ順の配列へ整列させる',
    },
    fixable: 'code',
    messages: {
      grouped:
        'クラス配列をカテゴリ順（layout・sizing・spacing・surface・typography・motion・variants・other）へ整列してください',
      groupedWithComments:
        'クラス配列をカテゴリ順へ整列してください。要素にコメントがあるため自動修正しません',
      long: 'クラス文字列が80字を超えています（{{length}}字）。カテゴリ順の配列へ分割してください',
    },
    schema: [
      {
        type: 'object',
        properties: {
          spacingAny: { type: 'boolean' },
          extraMediaVariantPrefixes: {
            type: 'array',
            items: { type: 'string' },
          },
        },
        additionalProperties: false,
      },
    ],
    type: 'layout',
  },
}

export default rule
