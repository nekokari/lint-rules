import MarkdownIt from 'markdown-it'
import { lint } from 'markdownlint-cli2/markdownlint/promise'

// markdown-it pin は markdownlint-cli2 が依存するバージョンと一致させること
const markdownItFactory = () => new MarkdownIt({ html: true })

export const errorsOf = async (rule, fixture, ruleConfig = true) => {
  const results = await lint({
    config: { default: false, [rule.names[0]]: ruleConfig },
    customRules: [rule],
    markdownItFactory,
    strings: { 'fixture.md': fixture },
  })

  return results['fixture.md']
}

export const violationsOf = async (rule, fixture, ruleConfig = true) =>
  (await errorsOf(rule, fixture, ruleConfig)).map((error) => error.lineNumber)
