/* Meowdown 代码高亮：轻量通用分词，不依赖第三方库。前台 main.js 与编辑器 Markdown 预览共用 */
;(() => {
  const KEYWORDS = new Set(
    (
      'abstract as async await break case catch class const continue def default defer del delete do elif else enum export extends ' +
      'extern false final finally fn for from func function go goto if impl implements import in instanceof interface is lambda let loop match ' +
      'mod module mut namespace native new nil none not null of or and override package private protected pub public raise readonly record ' +
      'return self sealed select static struct super switch synchronized this throw throws trait true try type typeof union unsafe use using ' +
      'val var void volatile when where while with yield int long short byte char float double boolean bool string str u8 u16 u32 u64 i32 i64 usize ' +
      'select insert update delete from where join left right inner outer on group by order having limit offset into values set create table alter drop ' +
      'index primary key foreign references not null default and or as distinct union all exists between like is case when then end begin commit ' +
      'echo fi then esac done elif local export sudo'
    ).split(' ')
  )
  const HASH_COMMENT = /^(py|python|sh|bash|shell|zsh|yaml|yml|toml|ini|conf|dockerfile|docker|ruby|rb|r|nginx|properties|makefile|powershell|ps1|perl|env)$/
  const DASH_COMMENT = /^(sql|mysql|pgsql|postgresql|lua|haskell|hs)$/
  const MARKUP = /^(html|xml|vue|svg|markup|xhtml)$/
  const KEY_LANG = /^(yaml|yml|toml|ini|properties|env)$/

  const escapeHtml = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c])

  function tokenize(code, lang) {
    const parts = []
    if (MARKUP.test(lang)) {
      parts.push(['c', '<!--[\\s\\S]*?-->'], ['s', '"[^"]*"|\'[^\']*\''], ['k', '</?[\\w:-]+|/?>'], ['p', '[\\w:-]+(?==)'])
    } else {
      if (HASH_COMMENT.test(lang)) parts.push(['c', '#[^\\n]*'])
      else if (DASH_COMMENT.test(lang)) parts.push(['c', '--[^\\n]*|/\\*[\\s\\S]*?\\*/'])
      else parts.push(['c', '//[^\\n]*|/\\*[\\s\\S]*?\\*/'])
      if (KEY_LANG.test(lang)) parts.push(['p', '^[ \\t]*-?[ \\t]*[\\w.\\-]+(?=[ \\t]*[:=])'])
      if (lang === 'json') parts.push(['p', '"(?:[^"\\\\\\n]|\\\\.)*"(?=\\s*:)'])
      parts.push(
        ['s', '"(?:[^"\\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\\n]|\\\\.)*\'|`(?:[^`\\\\]|\\\\.)*`'],
        ['n', '\\b(?:0x[\\da-fA-F]+|\\d+(?:\\.\\d+)?(?:[eE][+-]?\\d+)?)[lLfFuU]?\\b'],
        ['f', '[A-Za-z_$][\\w$]*(?=\\s*\\()'],
        ['t', '\\b[A-Z][a-zA-Z0-9_]*[a-z][a-zA-Z0-9_]*\\b'],
        ['w', '[A-Za-z_$][\\w$]*'],
        ['o', '=>|->|::|[{}[\\]()]']
      )
    }
    const re = new RegExp(parts.map(([, p]) => `(${p})`).join('|'), 'gm')
    const tokens = []
    let last = 0
    let m
    while ((m = re.exec(code))) {
      if (m[0] === '') {
        re.lastIndex++
        continue
      }
      if (m.index > last) tokens.push(['', code.slice(last, m.index)])
      const idx = m.slice(1).findIndex((g) => g !== undefined)
      let cls = parts[idx][0]
      if (cls === 'f' && KEYWORDS.has(m[0])) cls = 'k'
      if (cls === 'w') cls = KEYWORDS.has(m[0].toLowerCase()) && !/^(yaml|yml|json)$/.test(lang) ? 'k' : ''
      if (cls === 't' && /^(sql|mysql|pgsql|sh|bash|shell|yaml|yml|json|text|plain|txt)$/.test(lang)) cls = ''
      tokens.push([cls, m[0]])
      last = re.lastIndex
    }
    if (last < code.length) tokens.push(['', code.slice(last)])
    return tokens
  }

  /** 分词结果 → 按行拆好的 HTML */
  function toLines(tokens) {
    const lines = ['']
    for (const [cls, text] of tokens) {
      text.split('\n').forEach((piece, i) => {
        if (i > 0) lines.push('')
        if (!piece) return
        const html = escapeHtml(piece)
        lines[lines.length - 1] += cls ? `<span class="tk-${cls}">${html}</span>` : html
      })
    }
    if (lines.length > 1 && lines[lines.length - 1] === '') lines.pop()
    return lines
  }

  /** data-line="2,4-6" → Set */
  function parseLines(spec) {
    const set = new Set()
    String(spec || '')
      .split(',')
      .forEach((part) => {
        const [a, b] = part.split('-').map((n) => parseInt(n, 10))
        if (!a) return
        for (let i = a; i <= (b || a); i++) set.add(i)
      })
    return set
  }

  const langOf = (el) => {
    const cls = `${el?.className || ''}`
    const m = cls.match(/(?:^|\s)(?:language|lang)-([\w+#.-]+)/)
    return m ? m[1].toLowerCase() : ''
  }

  /** 源码 → 每行一个 <span class="ln"> 的 HTML；marked 为需要高亮的行号集合 */
  function render(raw, lang, marked) {
    const plain = !lang || /^(text|txt|plain|plaintext|log|output)$/.test(lang)
    const lines = plain ? toLines([['', raw]]) : toLines(tokenize(raw, lang))
    return lines.map((html, i) => `<span class="ln${marked && marked.has(i + 1) ? ' hl' : ''}" data-n="${i + 1}">${html || ' '}</span>`).join('')
  }

  window.MeowdownHighlight = { tokenize, toLines, parseLines, langOf, escapeHtml, render }
})()
