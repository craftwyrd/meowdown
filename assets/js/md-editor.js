/* Meowdown 整页 Markdown 编辑器（不需要构建，只用 WordPress 自带的 wp.element 和 wp.media）
 *
 * 挂在经典编辑页的正文位置，取代 TinyMCE：
 * - #meowdown-md-source（name=meowdown_md）保存 Markdown 原文，服务端存进 post_content_filtered
 * - WordPress 自己的 #content 文本框（已隐藏）随时写入渲染好的 HTML，保存、自动保存、预览都照常工作
 * 渲染出的 HTML 里，图标和「隐藏内容」只是占位，由 inc/markdown.php 在前台输出时处理。 */
;(() => {
  const { createElement: el, useState, useRef, useEffect, useLayoutEffect, useMemo } = wp.element
  const memo = wp.element.memo || ((c) => c)

  const CFG = window.MEOWDOWN_EDITOR || { icons: {}, callouts: {} }
  const HL = window.MeowdownHighlight
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c])
  const iconHtml = (name, className) => el('span', { className, 'aria-hidden': true, dangerouslySetInnerHTML: { __html: CFG.icons[name] || '' } })
  const calloutKeys = Object.keys(CFG.callouts)

  /* ═════════════ Markdown 渲染 ═════════════ */

  /** 代码块信息串：```js title="app.js" {2,4-6} */
  function parseInfo(info) {
    info = String(info || '').trim()
    const lang = (info.match(/^[^\s{]+/) || [''])[0].toLowerCase()
    const t = info.match(/title=(?:"([^"]*)"|'([^']*)'|(\S+))/) || []
    const lines = (info.match(/\{([\d,\s-]+)\}/) || [])[1] || ''
    return { lang, title: t[1] || t[2] || t[3] || '', lines: lines.replace(/\s/g, '') }
  }

  const md = new window.marked.Marked({ gfm: true, breaks: false })
  md.use({
    hooks: {
      /** 连续多个空行：第一个照常分段，多出来的每个空行保留成一行空白（代码块里和缩进内容前不处理） */
      preprocess(src) {
        const lines = src.split('\n')
        const out = []
        let fence = null
        for (let i = 0; i < lines.length; i++) {
          const line = lines[i]
          const f = line.match(/^\s*(`{3,}|~{3,})/)
          if (f) {
            if (!fence) fence = f[1]
            else if (line.trim().startsWith(fence[0].repeat(fence.length))) fence = null
          }
          if (fence || line.trim() !== '' || i === 0 || lines[i - 1].trim() !== '') {
            out.push(line)
            continue
          }
          // 第 2 个及以后的连续空行
          let j = i
          while (j < lines.length && lines[j].trim() === '') j++
          const next = lines[j]
          if (next === undefined || /^\s/.test(next) || out.length === 0) {
            for (; i < j; i++) out.push('')
            i = j - 1
            continue
          }
          const extra = j - i
          out.push(Array(extra).fill('<br class="md-blank">').join('\n'), '')
          i = j - 1
        }
        return out.join('\n')
      },
    },
  })
  md.use({
    renderer: {
      // 输出和前台 main.js 约定的结构：<pre data-title data-line><code class="language-xx">
      code({ text, lang }) {
        const info = parseInfo(lang)
        const attrs = (info.title ? ` data-title="${esc(info.title)}"` : '') + (info.lines ? ` data-line="${info.lines}"` : '')
        return `<pre${attrs}><code${info.lang ? ` class="language-${esc(info.lang)}"` : ''}>${esc(text.replace(/\n$/, ''))}\n</code></pre>\n`
      },
    },
  })
  /* ───── 组件容器语法：:::名称 参数 … ::: ─────
   * 输出的 HTML 就是前台最终结构，前台不需要再解析 Markdown；
   * 只有「隐藏内容」输出成注释标记，由 PHP 在输出时按访客身份决定显示还是换成提示。 */
  const CALLOUT_ALIAS = { note: 'note', tip: 'tip', important: 'important', warning: 'warn', warn: 'warn', caution: 'caution' }
  const CONTAINER = /^(note|tip|important|warning|warn|caution|details|tabs|card|download|hidden)$/
  const homeHost = CFG.home || location.host
  const icon = (name, size) => (CFG.icons[name] || '').replace(/width="\d+" height="\d+"/, `width="${size}" height="${size}"`)
  // 保存的 HTML 里图标只写占位，前台由 PHP、预览由 previewHtml 换成 SVG：
  // 不会被 WordPress 的 HTML 过滤删掉，以后换图标旧文章也跟着变
  const iconTag = (name, size) => `<i class="md-icon" data-icon="${name}" data-size="${size}"></i>`

  /** 从 src 开头切出一个容器：返回 [整段原文, 名称, 参数, 内部文本]；没闭合时吃到结尾（边写边预览） */
  function cutContainer(src) {
    const head = src.match(/^:::([a-z]+)[ \t]*([^\n]*)(?:\n|$)/)
    if (!head || !CONTAINER.test(head[1])) return null
    const lines = src.slice(head[0].length).split('\n')
    const body = []
    let depth = 1
    let fence = null
    let used = head[0].length
    for (const line of lines) {
      used += line.length + 1
      const f = line.match(/^\s*(`{3,}|~{3,})/)
      if (f) {
        if (!fence) fence = f[1]
        else if (line.trim().startsWith(fence[0].repeat(fence.length))) fence = null
      } else if (!fence) {
        if (/^:::[a-z]/.test(line)) depth++
        else if (/^:::\s*$/.test(line) && --depth === 0) break
      }
      body.push(line)
    }
    return [src.slice(0, Math.min(used, src.length)), head[1], head[2].trim(), body.join('\n')]
  }

  md.use({
    extensions: [
      {
        name: 'mdContainer',
        level: 'block',
        start(src) {
          const m = src.match(/(?:^|\n):::[a-z]/)
          return m ? m.index + (m[0][0] === '\n' ? 1 : 0) : undefined
        },
        tokenizer(src) {
          const cut = cutContainer(src)
          if (!cut) return
          const [raw, kind, args, body] = cut
          const token = { type: 'mdContainer', raw, kind, args, body, tokens: [], panes: [] }
          if (kind === 'tabs') {
            let cur = null
            let fence = null
            body.split('\n').forEach((line) => {
              const f = line.match(/^\s*(`{3,}|~{3,})/)
              if (f) fence = fence ? null : f[1]
              const m = !fence && line.match(/^@tab\s+(.*)$/)
              if (m) token.panes.push((cur = { label: m[1].trim(), lines: [] }))
              else if (cur) cur.lines.push(line)
            })
            token.panes.forEach((pane) => (pane.tokens = this.lexer.blockTokens(pane.lines.join('\n'), [])))
          } else if (kind !== 'card' && kind !== 'download') {
            this.lexer.blockTokens(body, token.tokens)
          }
          return token
        },
        renderer(t) {
          const inner = () => this.parser.parse(t.tokens)
          if (CALLOUT_ALIAS[t.kind]) {
            const type = CALLOUT_ALIAS[t.kind]
            const info = CFG.callouts[type] || { icon: 'info', label: '' }
            return `<div class="callout ${type}">${iconTag(info.icon, 16)}<b>${esc(t.args || info.label)}</b><div>${inner()}</div></div>\n`
          }
          if (t.kind === 'details') {
            const open = /^open\b/.test(t.args)
            const title = t.args.replace(/^open\b\s*/, '') || '点击展开'
            return `<details class="md-collapse"${open ? ' open' : ''}><summary>${esc(title)}</summary><div class="md-collapse-body">${inner()}</div></details>\n`
          }
          if (t.kind === 'tabs') {
            const panes = t.panes.length ? t.panes : [{ label: '标签 1', tokens: t.tokens }]
            const nav = panes.map((p, i) => `<button type="button" role="tab" aria-selected="${i === 0}">${esc(p.label || `标签 ${i + 1}`)}</button>`).join('')
            const body = panes.map((p) => `<div class="md-tab" role="tabpanel">${p.label ? `<div class="md-tab-label">${esc(p.label)}</div>` : ''}${this.parser.parse(p.tokens)}</div>`).join('')
            return `<div class="md-tabs" data-tabs><div class="md-tabs-nav" role="tablist">${nav}</div>${body}</div>\n`
          }
          if (t.kind === 'card' || t.kind === 'download') {
            const download = t.kind === 'download'
            const lines = t.body.split('\n').map((l) => l.trim()).filter(Boolean)
            const opt = {}
            const text = lines.filter((l) => {
              const m = l.match(/^(按钮|信息|btn|meta)[:：]\s*(.*)$/i)
              if (m) opt[/按钮|btn/i.test(m[1]) ? 'btn' : 'meta'] = m[2]
              return !m
            })
            const url = t.args.split(/\s+/)[0] || ''
            if (!/^(https?:\/\/|\/)/i.test(url)) return `<p>${esc(t.raw)}</p>\n`
            let host = ''
            try {
              host = new URL(url, location.href).host
            } catch (e) {}
            const external = host && host !== homeHost
            const title = text[0] || (download ? decodeURIComponent(url.split(/[?#]/)[0].split('/').pop() || url) : host || url)
            const meta = opt.meta || (!download ? host : '')
            return (
              `<a class="md-card md-card--${download ? 'download' : 'link'}" href="${esc(url)}"${external ? ' target="_blank" rel="noopener"' : ''}${download && !external ? ' download' : ''}>` +
              `<span class="md-card-icon">${iconTag(download ? 'download' : 'link', 20)}</span>` +
              `<span class="md-card-body"><b>${esc(title)}</b>${text.length > 1 ? `<small>${esc(text.slice(1).join(' '))}</small>` : ''}${meta ? `<span class="md-card-meta">${esc(meta)}</span>` : ''}</span>` +
              `<span class="md-card-btn">${esc(opt.btn || (download ? '下载' : '访问'))}</span></a>\n`
            )
          }
          if (t.kind === 'hidden') {
            const mode = /^login\b/.test(t.args) ? 'login' : 'reply'
            return `<!--md-hidden:${mode}-->\n${inner()}<!--/md-hidden-->\n`
          }
          return ''
        },
      },
    ],
  })

  const renderMarkdown = (src) => (src.trim() ? md.parse(src) : '')

  /** 预览前清理：编辑别人的文章时不执行其中的脚本 */
  function sanitize(root) {
    root.querySelectorAll('script, style, object, embed, link, meta, base, form, frame, frameset').forEach((n) => n.remove())
    root.querySelectorAll('*').forEach((n) => {
      Array.from(n.attributes).forEach((a) => {
        const name = a.name.toLowerCase()
        const badUrl = /^(href|src|xlink:href|action|formaction|poster|data)$/.test(name) && /^\s*(javascript|vbscript|data:(?!image\/))/i.test(a.value)
        if (name.startsWith('on') || name === 'srcdoc' || badUrl) n.removeAttribute(a.name)
      })
    })
  }

  /** 把渲染好的 HTML 加工成和前台一致的样子：提示块、代码块外框与高亮 */
  function previewHtml(html) {
    if (!html) return ''
    html = html
      .replace(/<i class="md-icon" data-icon="([\w-]+)" data-size="(\d+)"><\/i>/g, (m, name, size) => icon(name, size))
      .replace(/<!--md-hidden:(reply|login)-->/g, (m, mode) => `<div class="md-hidden is-open"><div class="md-hidden-tag">${icon('unlock', 14)}${mode === 'login' ? '登录可见的内容' : '评论可见的内容'}</div>`)
      .replace(/<!--\/md-hidden-->/g, '</div>')
    const doc = new DOMParser().parseFromString(`<div>${html}</div>`, 'text/html')
    const root = doc.body.firstElementChild
    sanitize(root)

    const types = { NOTE: 'note', TIP: 'tip', IMPORTANT: 'important', WARNING: 'warn', CAUTION: 'caution' }
    root.querySelectorAll('blockquote').forEach((bq) => {
      const p = bq.firstElementChild
      const m = p && p.tagName === 'P' && p.innerHTML.match(/^\s*\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*(?:<br\s*\/?>)?\s*/i)
      if (!m) return
      const type = types[m[1].toUpperCase()]
      const info = CFG.callouts[type] || { icon: 'info', label: '' }
      p.innerHTML = p.innerHTML.slice(m[0].length)
      if (!p.innerHTML.trim()) p.remove()
      const box = doc.createElement('div')
      box.className = `callout ${type}`
      box.innerHTML = `${CFG.icons[info.icon] || ''}<b>${esc(info.label)}</b>`
      const body = doc.createElement('div')
      while (bq.firstChild) body.appendChild(bq.firstChild)
      box.appendChild(body)
      bq.replaceWith(box)
    })

    root.querySelectorAll('pre').forEach((pre) => {
      const code = pre.querySelector('code') || pre
      const lang = HL.langOf(code)
      const raw = code.textContent.replace(/\n$/, '')
      const n = raw.split('\n').length
      const title = lang === 'mermaid' ? '图表在前台渲染' : pre.dataset.title || ''
      code.innerHTML = HL.render(raw, lang === 'mermaid' ? '' : lang, HL.parseLines(pre.dataset.line))
      const box = doc.createElement('div')
      box.className = 'codebox' + (n > 3 ? ' numbered' : '')
      box.innerHTML = `<div class="bar"><span class="lang">${esc(lang || 'text')}</span>${title ? `<span class="title">${esc(title)}</span>` : ''}</div>`
      pre.replaceWith(box)
      box.appendChild(pre)
    })

    root.querySelectorAll('table').forEach((t) => {
      const wrap = doc.createElement('div')
      wrap.className = 'table-wrap'
      t.replaceWith(wrap)
      wrap.appendChild(t)
    })
    // 标签页：和前台一样只显示第一页，点击切换由编辑器处理
    root.querySelectorAll('.md-tabs').forEach((tabs) => {
      tabs.classList.add('is-ready')
      tabs.querySelectorAll(':scope > .md-tab').forEach((pane, i) => i && pane.setAttribute('hidden', ''))
    })
    root.querySelectorAll('a[href]').forEach((a) => a.setAttribute('target', '_blank'))
    return root.innerHTML
  }

  // 供调试和演示内容生成使用：MeowdownMarkdown.render(md) 得到保存的 HTML，preview(html) 得到编辑器预览
  window.MeowdownMarkdown = { render: renderMarkdown, preview: previewHtml }

  /* ═════════════ Markdown 编辑器 ═════════════ */

  /** 文本框编辑操作：都返回 [新文本, 选区起点, 选区终点] */
  const ops = {
    wrap(value, s, e, before, after = before, placeholder = '文字') {
      const sel = value.slice(s, e) || placeholder
      const text = before + sel + after
      return [value.slice(0, s) + text + value.slice(e), s + before.length, s + before.length + sel.length]
    },
    /** 选中的每一行加前缀（再点一次去掉） */
    prefix(value, s, e, prefix) {
      const start = value.lastIndexOf('\n', s - 1) + 1
      let end = value.indexOf('\n', e)
      if (end < 0) end = value.length
      const lines = value.slice(start, end).split('\n')
      const strip = /^(#{1,6} |> |- \[[ x]\] |[-*+] |\d+\. )/
      const all = lines.every((l) => l.startsWith(prefix === '1. ' ? '1. ' : prefix) || (prefix === '1. ' && /^\d+\. /.test(l)))
      const out = lines
        .map((l, i) => {
          if (all) return l.replace(strip, '')
          const body = l.replace(strip, '')
          return (prefix === '1. ' ? `${i + 1}. ` : prefix) + body
        })
        .join('\n')
      return [value.slice(0, start) + out + value.slice(end), start, start + out.length]
    },
    /** 在光标处插入一整块（前后补空行），sel 为块内要选中的文字 */
    block(value, s, e, text, sel) {
      const before = value.slice(0, s)
      const after = value.slice(e)
      const head = before === '' || before.endsWith('\n\n') ? '' : before.endsWith('\n') ? '\n' : '\n\n'
      const tail = after === '' || after.startsWith('\n\n') ? '' : after.startsWith('\n') ? '\n' : '\n\n'
      const at = before.length + head.length
      const i = sel ? text.indexOf(sel) : -1
      return [before + head + text + tail + after, i >= 0 ? at + i : at + text.length, i >= 0 ? at + i + sel.length : at + text.length]
    },
    insert(value, s, e, text) {
      return [value.slice(0, s) + text + value.slice(e), s + text.length, s + text.length]
    },
  }

  const TOOLS = [
    { k: 'b', inline: true, label: 'B', title: '加粗（Ctrl+B）', run: (v, s, e) => ops.wrap(v, s, e, '**'), style: { fontWeight: 800 } },
    { k: 'i', inline: true, label: 'I', title: '斜体（Ctrl+I）', run: (v, s, e) => ops.wrap(v, s, e, '*'), style: { fontStyle: 'italic' } },
    { k: 'del', inline: true, label: 'S', title: '删除线', run: (v, s, e) => ops.wrap(v, s, e, '~~'), style: { textDecoration: 'line-through' } },
    { k: 'mark', inline: true, label: '亮', title: '高亮', run: (v, s, e) => ops.wrap(v, s, e, '<mark>', '</mark>') },
    '|',
    { k: 'h2', label: 'H2', title: '二级标题', run: (v, s, e) => ops.prefix(v, s, e, '## ') },
    { k: 'h3', label: 'H3', title: '三级标题', run: (v, s, e) => ops.prefix(v, s, e, '### ') },
    { k: 'quote', label: '❝', title: '引用', run: (v, s, e) => ops.prefix(v, s, e, '> ') },
    { k: 'ul', label: '•', title: '无序列表', run: (v, s, e) => ops.prefix(v, s, e, '- ') },
    { k: 'ol', label: '1.', title: '有序列表', run: (v, s, e) => ops.prefix(v, s, e, '1. ') },
    { k: 'task', label: '☑', title: '任务列表', run: (v, s, e) => ops.prefix(v, s, e, '- [ ] ') },
    '|',
    { k: 'link', inline: true, label: '链接', title: '链接（Ctrl+K）', run: (v, s, e) => { const r = ops.wrap(v, s, e, '[', '](https://)', '链接文字'); return v.slice(s, e) ? [r[0], r[2] + 2, r[2] + 10] : r } },
    { k: 'img', label: '图片', title: '从媒体库插入图片', media: true },
    { k: 'code', inline: true, label: '`c`', title: '行内代码', run: (v, s, e) => ops.wrap(v, s, e, '`', '`', 'code') },
    { k: 'kbd', inline: true, label: '⌨', title: '键盘按键', run: (v, s, e) => ops.wrap(v, s, e, '<kbd>', '</kbd>', 'Ctrl') },
    '|',
    { k: 'pre', label: '{ }', title: '代码块（可写标题和高亮行）', run: (v, s, e) => ops.block(v, s, e, '```js title="示例.js" {2}\n' + (v.slice(s, e) || 'const hello = "Meowdown"\nconsole.log(hello)') + '\n```', 'js') },
    { k: 'table', label: '表格', title: '插入表格（左侧直接编辑格子）', table: true, run: (v, s, e) => ops.block(v, s, e, TABLE_TEMPLATE) },
    {
      k: 'callout',
      label: '提示框',
      title: '提示框',
      menu: calloutKeys.map((key) => ({ key, label: CFG.callouts[key].label, icon: CFG.callouts[key].icon, run: (v, s, e) => container(v, s, e, CALLOUT_SYNTAX[key], '', '内容') })),
    },
    {
      k: 'widgets',
      label: '组件',
      title: '插入组件',
      menu: [
        { key: 'details', label: '折叠块', icon: 'chevron', run: (v, s, e) => container(v, s, e, 'details', '点击展开', '折叠起来的内容') },
        { key: 'tabs', label: '标签页', icon: 'menu', run: (v, s, e) => ops.block(v, s, e, ':::tabs\n@tab Windows\n\n```powershell\nwinget install Git.Git\n```\n\n@tab macOS / Linux\n\n```bash\nbrew install git\n```\n:::', 'Windows') },
        { key: 'card', label: '链接卡片', icon: 'link', run: (v, s, e) => ops.block(v, s, e, ':::card https://example.com\n标题\n一句话介绍（可选）\n:::', 'https://example.com') },
        { key: 'download', label: '下载卡片（选文件）', icon: 'download', media: 'file' },
        { key: 'reply', label: '评论后可见', icon: 'lock', run: (v, s, e) => container(v, s, e, 'hidden', 'reply', '评论并通过审核后才能看到的内容') },
        { key: 'login', label: '登录后可见', icon: 'lock', run: (v, s, e) => container(v, s, e, 'hidden', 'login', '登录后才能看到的内容') },
      ],
    },
    { k: 'mermaid', label: '图表', title: 'Mermaid 图表', run: (v, s, e) => ops.block(v, s, e, '```mermaid\ngraph LR\n  A[开始] --> B{判断}\n  B -->|是| C[结束]\n  B -->|否| A\n```', 'graph LR') },
    { k: 'hr', label: '—', title: '分隔线', run: (v, s, e) => ops.block(v, s, e, '---') },
  ]
  const CALLOUT_SYNTAX = { note: 'note', tip: 'tip', important: 'important', warn: 'warning', caution: 'caution' }

  /** 插入 :::容器，有选中文字时把它包进去 */
  function container(v, s, e, kind, args, placeholder) {
    const sel = v.slice(s, e)
    return ops.block(v, s, e, `:::${kind}${args ? ' ' + args : ''}\n${sel || placeholder}\n:::`, sel ? undefined : placeholder)
  }

  const HELP = [
    ['**加粗**  *斜体*  ~~删除~~  <mark>高亮</mark>  <kbd>Ctrl</kbd>', '常用格式'],
    ['```js title="文件名" {2,4-6}', '代码块：语言、标题、高亮第 2、4~6 行；```mermaid 画图'],
    [':::tip 可选标题  …  :::', '提示框：note / tip / important / warning / caution（也支持 > [!TIP]）'],
    [':::details 标题  …  :::', '折叠块；写 :::details open 标题 默认展开'],
    [':::tabs  @tab 名称  …  :::', '标签页，每个 @tab 开始一页'],
    [':::card 网址  标题  介绍  :::', '链接卡片；:::download 网址 为下载卡片，可加「按钮: 文字」「信息: v1.0 · 3MB」'],
    [':::hidden reply / login  …  :::', '隐藏内容：评论后可见 / 登录后可见'],
    ['Tab / Ctrl+B / Ctrl+I / Ctrl+K', '缩进、加粗、斜体、链接；列表里回车自动续写'],
    ['| 表头 | 表头 |', '表格在左侧直接编辑格子：Tab 下一格、Enter 下一行、工具条加删行列，「源码」切回竖线写法'],
  ]

  /* ═════════════ 编辑区着色（类似 Typora 的源码模式） ═════════════
   * 文本框文字透明，下面垫一层同样排版的着色层。只改颜色和背景，不改字重、字号，保证和光标位置对齐。 */
  const INLINE = /(`+)([^`\n]*?)\1|(\*\*|__)(?=\S)([^\n]*?\S)\3|(!?\[)([^\]\n]*)(\]\()([^)\n]*)(\))|(<\/?[a-zA-Z][^>\n]*>)/g
  const span = (cls, text) => `<span class="${cls}">${HL.escapeHtml(text)}</span>`

  function inlineHtml(text) {
    let out = ''
    let last = 0
    let m
    INLINE.lastIndex = 0
    while ((m = INLINE.exec(text))) {
      if (m.index > last) out += HL.escapeHtml(text.slice(last, m.index))
      if (m[1]) out += span('h-code', m[0])
      else if (m[3]) out += span('h-mark', m[3]) + span('h-strong', m[4]) + span('h-mark', m[3])
      else if (m[5]) out += span('h-mark', m[5]) + span('h-link', m[6]) + span('h-mark', m[7]) + span('h-url', m[8]) + span('h-mark', m[9])
      else out += span('h-tag', m[0])
      last = INLINE.lastIndex
    }
    return out + HL.escapeHtml(text.slice(last))
  }

  function lineHtml(line) {
    let m
    if ((m = line.match(/^(#{1,6}\s)(.*)$/))) return ['h', span('h-mark', m[1]) + inlineHtml(m[2])]
    if (/^(:::|@tab\s)/.test(line)) return ['x', HL.escapeHtml(line)]
    if (/^\s*(-{3,}|\*{3,}|_{3,})\s*$/.test(line)) return ['r', HL.escapeHtml(line)]
    if ((m = line.match(/^(\s*>+\s?)(.*)$/))) return ['q', span('h-mark', m[1]) + inlineHtml(m[2])]
    if ((m = line.match(/^(\s*)([-*+]|\d+[.)])(\s+)(\[[ xX]\]\s)?(.*)$/))) return ['', HL.escapeHtml(m[1]) + span('h-list', m[2]) + m[3] + (m[4] ? span('h-list', m[4]) : '') + inlineHtml(m[5])]
    if (/^\s*\|/.test(line)) return ['t', inlineHtml(line).replace(/\|/g, '<span class="h-mark">|</span>')]
    return ['', inlineHtml(line)]
  }

  function highlightSource(src) {
    const lines = src.split('\n')
    const out = []
    const row = (cls, html) => out.push(`<div class="l${cls ? ' ' + cls : ''}">${html || ' '}</div>`)
    for (let i = 0; i < lines.length; i++) {
      const f = lines[i].match(/^\s*(`{3,}|~{3,})\s*([^\s`{]*)/)
      if (!f) {
        row(...lineHtml(lines[i]))
        continue
      }
      // 代码块：围栏行 + 按语言着色的代码
      const close = f[1][0].repeat(f[1].length)
      row('f', HL.escapeHtml(lines[i]))
      let j = i + 1
      while (j < lines.length && !lines[j].trim().startsWith(close)) j++
      const code = lines.slice(i + 1, j)
      if (code.length) {
        const lang = f[2].toLowerCase()
        const plain = !lang || /^(text|txt|plain|plaintext|log|output|mermaid)$/.test(lang)
        const html = HL.toLines(plain ? [['', code.join('\n')]] : HL.tokenize(code.join('\n'), lang))
        code.forEach((c, k) => row('c', html[k]))
      }
      if (j < lines.length) row('f', HL.escapeHtml(lines[j]))
      i = j
    }
    return out.join('')
  }

  const MODE_KEY = 'meowdown-md-mode'
  const readMode = () => {
    try {
      return localStorage.getItem(MODE_KEY) || 'split'
    } catch (e) {
      return 'split'
    }
  }

  /** 打开媒体库：type 为 image 时可多选图片，否则选一个任意文件 */
  function openMedia(type, onSelect) {
    if (!window.wp || !wp.media) return
    const frame = wp.media({
      title: type === 'image' ? '插入图片' : '选择要下载的文件',
      button: { text: '插入' },
      library: type === 'image' ? { type: 'image' } : {},
      multiple: type === 'image',
    })
    frame.on('select', () => onSelect(frame.state().get('selection').toJSON()))
    frame.open()
  }

  /* ═════════════ 表格：Markdown ⇄ 二维数组 ═════════════ */

  const TABLE_TEMPLATE = '| 列 1 | 列 2 | 列 3 |\n| --- | --- | --- |\n|  |  |  |\n|  |  |  |'
  const DELIM_CELL = /^:?-+:?$/

  /** 拆一行表格：去掉首尾竖线，\| 还原成 | */
  function splitRow(line) {
    let s = line.trim()
    if (s.startsWith('|')) s = s.slice(1)
    if (s.endsWith('|') && !s.endsWith('\\|')) s = s.slice(0, -1)
    const cells = []
    let cur = ''
    for (let i = 0; i < s.length; i++) {
      if (s[i] === '\\' && s[i + 1] === '|') {
        cur += '|'
        i++
      } else if (s[i] === '|') {
        cells.push(cur.trim())
        cur = ''
      } else cur += s[i]
    }
    cells.push(cur.trim())
    return cells
  }

  /** lines[i] 开始是不是一张表格：是则返回 { end, table }（end 为表格后一行的下标） */
  function tableAt(lines, i) {
    const head = lines[i]
    const delim = lines[i + 1]
    if (!head || !delim || !head.includes('|') || !delim.includes('|') || !/^ {0,3}\S/.test(head)) return null
    const d = splitRow(delim)
    const h = splitRow(head)
    if (h.length !== d.length || !d.every((c) => DELIM_CELL.test(c))) return null
    let end = i + 2
    while (end < lines.length && lines[end].trim() !== '' && lines[end].includes('|') && !/^\s*(`{3,}|~{3,}|:::)/.test(lines[end])) end++
    const body = lines.slice(i + 2, end).map(splitRow)
    // 某行比表头多出格子时不接管，免得编辑后丢内容
    if (body.some((r) => r.length > h.length)) return null
    const align = d.map((c) => (c.startsWith(':') && c.endsWith(':') ? 'center' : c.endsWith(':') ? 'right' : c.startsWith(':') ? 'left' : ''))
    return { end, table: { align, rows: [h, ...body.map((r) => h.map((_, k) => r[k] || ''))] } }
  }

  /** 字符显示宽度（中文等全角按 2 算），用来对齐源码里的竖线 */
  const textWidth = (s) => Array.from(s).reduce((n, ch) => n + (/[ᄀ-ᅟ⺀-꓏가-힣豈-﫿︰-﹏＀-｠￠-￦]/.test(ch) ? 2 : 1), 0)

  function tableText({ align, rows }) {
    const cells = rows.map((r) => align.map((_, i) => String(r[i] || '').replace(/\n/g, ' ').replace(/\|/g, '\\|')))
    const w = align.map((_, i) => Math.max(3, ...cells.map((r) => textWidth(r[i]))))
    const line = (r) => '| ' + r.map((c, i) => c + ' '.repeat(w[i] - textWidth(c))).join(' | ') + ' |'
    const delim = align.map((a, i) => {
      const d = '-'.repeat(w[i])
      return a === 'center' ? `:${d.slice(2)}:` : a === 'right' ? `${d.slice(1)}:` : a === 'left' ? `:${d.slice(1)}` : d
    })
    return [line(cells[0]), '| ' + delim.join(' | ') + ' |', ...cells.slice(1).map(line)].join('\n')
  }

  /* ═════════════ 左侧编辑区的「块」：普通源码 / 表格 ═════════════
   * 整篇 = 各块的 text 用换行连起来。表格块没改动时保留原文，改动后才重新生成源码。 */
  let SEG_ID = 0
  const mkSeg = (type, text, extra) => ({ id: ++SEG_ID, type, text, ...extra })

  /** 把一段源码拆成块：代码块里的不算表格 */
  function segment(src) {
    const lines = src.split('\n')
    const out = []
    let buf = []
    let fence = null
    const flush = () => {
      if (buf.length) out.push(mkSeg('text', buf.join('\n')))
      buf = []
    }
    for (let i = 0; i < lines.length; i++) {
      const line = lines[i]
      const f = line.match(/^\s*(`{3,}|~{3,})/)
      if (f) {
        if (!fence) fence = f[1]
        else if (line.trim().startsWith(fence[0].repeat(fence.length))) fence = null
      } else if (!fence) {
        const t = tableAt(lines, i)
        if (t) {
          flush()
          out.push(mkSeg('table', lines.slice(i, t.end).join('\n'), { table: t.table, view: 'grid' }))
          i = t.end - 1
          continue
        }
      }
      buf.push(line)
    }
    flush()
    return out
  }

  /** 相邻的源码块合并；表格前后总留一个源码块，光标才有地方落 */
  function normalize(segs) {
    const out = []
    for (const sg of segs) {
      const last = out[out.length - 1]
      if (sg.type === 'text' && last && last.type === 'text') out[out.length - 1] = { ...last, text: last.text + '\n' + sg.text }
      else {
        if (sg.type === 'table' && (!last || last.type === 'table')) out.push(mkSeg('text', ''))
        out.push(sg)
      }
    }
    if (!out.length || out[out.length - 1].type === 'table') out.push(mkSeg('text', ''))
    return out
  }

  const joinSegs = (segs) => segs.map((sg) => sg.text).join('\n')

  /** 自动撑高的文本框 */
  const autoSize = (t) => {
    if (!t) return
    t.style.height = 'auto'
    t.style.height = `${t.scrollHeight}px`
  }

  /* ───── 普通源码块：透明文本框 + 着色层 ───── */
  function TextBlock({ seg, placeholder, layout, onText, onKey, onFocusSeg, onBlurSeg, onSel }) {
    const ta = useRef(null)
    const colored = useMemo(() => highlightSource(seg.text), [seg.text])
    // 只在自己的文字或整体布局变化时量高度，不牵动其他块
    useLayoutEffect(() => autoSize(ta.current), [seg.text, layout])
    return el(
      'div',
      { className: 'md-input md-seg', 'data-seg': seg.id },
      el('div', { className: 'md-hl', 'aria-hidden': true, dangerouslySetInnerHTML: { __html: colored } }),
      el('textarea', {
        ref: ta,
        className: 'md-textarea',
        'data-seg': seg.id,
        rows: 1,
        value: seg.text,
        spellCheck: false,
        placeholder,
        onChange: (ev) => onText(seg.id, ev.target.value),
        onKeyDown: (ev) => onKey(ev, seg),
        onFocus: () => onFocusSeg(seg.id),
        onBlur: (ev) => onBlurSeg(seg.id, ev),
        onSelect: onSel,
        onKeyUp: onSel,
        onMouseUp: onSel,
      })
    )
  }

  /* ───── 表格块：直接编辑格子，可切换源码 ───── */
  function TableBlock({ seg, layout, onTable, onSource, onRemove, onCellKey, onFocusSeg }) {
    const { align, rows } = seg.table
    const [cur, setCur] = useState([0, 0])
    const [confirmDel, setConfirmDel] = useState(false)
    const box = useRef(null)
    // 行列变化或整体布局变化时才统一量一遍格子高度；打字时只量正在编辑的那一格（见 onChange）
    useLayoutEffect(() => {
      box.current && box.current.querySelectorAll('.md-cell').forEach(autoSize)
    }, [rows.length, align.length, layout])

    const focusCell = (r, c) => {
      requestAnimationFrame(() => {
        const cell = box.current && box.current.querySelector(`.md-cell[data-r="${r}"][data-c="${c}"]`)
        if (cell) {
          cell.focus()
          cell.select()
        }
      })
    }
    const change = (nextRows, nextAlign = align, focus) => {
      onTable(seg.id, { align: nextAlign, rows: nextRows })
      if (focus) focusCell(...focus)
    }
    const [r0, c0] = cur
    // 点按钮时的当前格：以真正有焦点的格子为准（工具条按钮不抢焦点）
    const pos = () => {
      const live = document.activeElement
      return live && live.classList.contains('md-cell') && Number(live.dataset.seg) === seg.id ? [Number(live.dataset.r), Number(live.dataset.c)] : cur
    }
    const blank = () => align.map(() => '')
    const setAlign = (to) => {
      const [, c] = pos()
      change(rows, align.map((a, i) => (i === c ? (a === to ? '' : to) : a)), pos())
    }
    const actions = {
      alignL: () => setAlign('left'),
      alignC: () => setAlign('center'),
      alignR: () => setAlign('right'),
      rowAbove: () => {
        const [r, c] = pos()
        if (r > 0) change([...rows.slice(0, r), blank(), ...rows.slice(r)], align, [r, c])
      },
      rowBelow: () => {
        const [r, c] = pos()
        change([...rows.slice(0, r + 1), blank(), ...rows.slice(r + 1)], align, [r + 1, c])
      },
      colLeft: () => {
        const [, c] = pos()
        change(rows.map((row, i) => [...row.slice(0, c), i === 0 ? '新列' : '', ...row.slice(c)]), [...align.slice(0, c), '', ...align.slice(c)], [0, c])
      },
      colRight: () => {
        const [, c] = pos()
        change(rows.map((row, i) => [...row.slice(0, c + 1), i === 0 ? '新列' : '', ...row.slice(c + 1)]), [...align.slice(0, c + 1), '', ...align.slice(c + 1)], [0, c + 1])
      },
      delRow: () => {
        const [r, c] = pos()
        if (r > 0 && rows.length > 2) change(rows.filter((_, i) => i !== r), align, [Math.min(r, rows.length - 2), c])
      },
      delCol: () => {
        const [r, c] = pos()
        if (align.length > 1) change(rows.map((row) => row.filter((_, i) => i !== c)), align.filter((_, i) => i !== c), [r, Math.min(c, align.length - 2)])
      },
    }

    const onKeyDown = (ev, r, c) => {
      const t = ev.currentTarget
      const last = rows.length - 1
      const go = (nr, nc) => {
        ev.preventDefault()
        focusCell(nr, nc)
      }
      if (ev.key === 'Tab') {
        if (ev.shiftKey) {
          if (c > 0) return go(r, c - 1)
          if (r > 0) return go(r - 1, align.length - 1)
          return
        }
        if (c < align.length - 1) return go(r, c + 1)
        if (r < last) return go(r + 1, 0)
        ev.preventDefault()
        return change([...rows, blank()], align, [r + 1, 0])
      }
      if (ev.key === 'Enter' && !ev.isComposing) {
        ev.preventDefault()
        if (ev.shiftKey) {
          document.execCommand('insertText', false, '<br>')
          return
        }
        if (ev.ctrlKey || ev.metaKey || r === last) return change([...rows.slice(0, r + 1), blank(), ...rows.slice(r + 1)], align, [r + 1, c])
        return go(r + 1, c)
      }
      if (ev.key === 'ArrowUp' && !ev.shiftKey && t.selectionStart === t.selectionEnd && !t.value.slice(0, t.selectionStart).includes('\n')) {
        if (r > 0) return go(r - 1, c)
        ev.preventDefault()
        return onCellKey('up', seg)
      }
      if (ev.key === 'ArrowDown' && !ev.shiftKey && t.selectionStart === t.selectionEnd) {
        if (r < last) return go(r + 1, c)
        ev.preventDefault()
        return onCellKey('down', seg)
      }
    }

    const btn = (key, label, title, run, disabled) =>
      el('button', { key, type: 'button', className: 'md-tbl-btn', title, disabled, onMouseDown: (ev) => ev.preventDefault(), onClick: run }, label)
    const cell = (text, r, c) =>
      el('textarea', {
        className: 'md-cell',
        rows: 1,
        value: text,
        'data-r': r,
        'data-c': c,
        'data-seg': seg.id,
        spellCheck: false,
        placeholder: r === 0 ? '表头' : '',
        style: { textAlign: align[c] || 'left' },
        onChange: (ev) => {
          autoSize(ev.target)
          change(rows.map((row, i) => (i === r ? row.map((v, j) => (j === c ? ev.target.value.replace(/\n/g, ' ') : v)) : row)))
        },
        onFocus: () => {
          setCur([r, c])
          setConfirmDel(false)
          onFocusSeg(seg.id, true)
        },
        onKeyDown: (ev) => onKeyDown(ev, r, c),
      })

    return el(
      'div',
      { className: 'md-tbl md-seg', 'data-seg': seg.id, ref: box },
      el(
        'div',
        { className: 'md-tbl-bar' },
        el('span', { className: 'md-tbl-tag' }, `表格 ${rows.length - 1} 行 × ${align.length} 列`),
        btn('al', '居左', '当前列左对齐', actions.alignL),
        btn('ac', '居中', '当前列居中', actions.alignC),
        btn('ar', '居右', '当前列右对齐', actions.alignR),
        el('span', { key: 's1', className: 'md-sep' }),
        btn('ra', '↑ 插入行', '在当前行上方插入一行', actions.rowAbove, r0 === 0),
        btn('rb', '↓ 插入行', '在当前行下方插入一行（Ctrl+Enter）', actions.rowBelow),
        btn('cl', '← 插入列', '在当前列左侧插入一列', actions.colLeft),
        btn('cr', '→ 插入列', '在当前列右侧插入一列', actions.colRight),
        el('span', { key: 's2', className: 'md-sep' }),
        btn('dr', '删除行', '删除当前行（表头不能删）', actions.delRow, r0 === 0 || rows.length <= 2),
        btn('dc', '删除列', '删除当前列', actions.delCol, align.length <= 1),
        el('span', { key: 'sp', className: 'md-tbl-space' }),
        btn('src', '源码', '切换成 Markdown 源码编辑', () => onSource(seg.id)),
        btn('rm', confirmDel ? '确认删除？' : '删除表格', '删除整张表格', () => (confirmDel ? onRemove(seg.id) : setConfirmDel(true)))
      ),
      el(
        'div',
        { className: 'md-tbl-scroll' },
        el(
          'table',
          null,
          el('thead', null, el('tr', null, rows[0].map((text, c) => el('th', { key: c, className: r0 === 0 && c0 === c ? 'is-cur' : '' }, cell(text, 0, c))))),
          el(
            'tbody',
            null,
            rows.slice(1).map((row, i) =>
              el('tr', { key: i }, row.map((text, c) => el('td', { key: c, className: r0 === i + 1 && c0 === c ? 'is-cur' : '' }, cell(text, i + 1, c))))
            )
          )
        )
      ),
      el('div', { className: 'md-tbl-tip' }, 'Tab 下一格 · Enter 下一行 · Ctrl+Enter 插入行 · Shift+Enter 换行（<br>）')
    )
  }

  /* ═════════════ 编辑器 ═════════════ */
  const TextBlockM = memo(TextBlock)
  const TableBlockM = memo(TableBlock)

  function MarkdownEditor({ initial, onChange, api }) {
    const [segs, setSegs] = useState(() => normalize(segment(initial)))
    const [mode, setModeState] = useState(readMode)
    const [menu, setMenu] = useState('')
    const [help, setHelp] = useState(false)
    const [full, setFull] = useState(false)
    const root = useRef(null)
    const src = useRef(null)
    const pane = useRef(null)
    const segsRef = useRef(segs)
    segsRef.current = segs
    // 最近一次光标所在：源码块 id + 选区，或表格格子
    const active = useRef({ id: segs[0].id, s: 0, e: 0, cell: false })
    const pendingFocus = useRef(null)

    const value = useMemo(() => joinSegs(segs), [segs])
    const valueRef = useRef(value)
    valueRef.current = value
    // 渲染整篇和刷新预览比较重：停手 200ms 后再做，打字时不卡
    const [shown, setShown] = useState(value)
    useEffect(() => {
      if (value === shown) return
      const timer = setTimeout(() => setShown(value), 200)
      return () => clearTimeout(timer)
    }, [value])
    const html = useMemo(() => renderMarkdown(shown), [shown])
    const preview = useMemo(() => previewHtml(html), [html])
    const sent = useRef(value)
    useEffect(() => {
      if (shown !== sent.current) {
        sent.current = shown
        onChange(shown, html)
      }
    }, [shown, html])
    // 保存、预览、自动保存前调用：把还没来得及渲染的最新内容写进表单
    if (api) {
      api.flush = () => {
        const v = valueRef.current
        if (v !== sent.current) {
          sent.current = v
          onChange(v, renderMarkdown(v))
        }
      }
    }

    const setMode = (m) => {
      setModeState(m)
      try {
        localStorage.setItem(MODE_KEY, m)
      } catch (e) {}
    }

    // 点空白处收起菜单；全屏时 Esc 退出
    useEffect(() => {
      const close = (ev) => !ev.target.closest('.md-menu-wrap') && setMenu('')
      const key = (ev) => ev.key === 'Escape' && setFull(false)
      document.addEventListener('mousedown', close)
      document.addEventListener('keydown', key)
      return () => {
        document.removeEventListener('mousedown', close)
        document.removeEventListener('keydown', key)
      }
    }, [])
    useEffect(() => {
      document.body.classList.toggle('md-fullscreen-open', full)
    }, [full])

    /* ───── 光标定位 ───── */
    const segEl = (id) => root.current && root.current.querySelector(`textarea.md-textarea[data-seg="${id}"]`)
    const focusText = (id, pos) => {
      const t = segEl(id)
      if (!t) return
      const p = pos === 'end' ? t.value.length : pos
      t.focus({ preventScroll: true })
      t.setSelectionRange(p, p)
      const r = t.getBoundingClientRect()
      const box = src.current && src.current.getBoundingClientRect()
      if (box && (r.top > box.bottom - 40 || r.bottom < box.top + 40)) t.scrollIntoView({ block: 'nearest' })
    }
    const focusCell = (id, r, c) => {
      const cell = root.current && root.current.querySelector(`.md-tbl[data-seg="${id}"] .md-cell[data-r="${r}"][data-c="${c}"]`)
      if (cell) {
        cell.focus()
        cell.select()
      }
    }
    useLayoutEffect(() => {
      const f = pendingFocus.current
      if (!f) return
      pendingFocus.current = null
      if (f.cell) focusCell(f.id, f.r, f.c)
      else {
        const t = segEl(f.id)
        if (t) {
          t.focus({ preventScroll: true })
          t.setSelectionRange(f.s, f.e)
        }
      }
    })

    /* ───── 块的增删改 ───── */
    const setText = (id, text) => setSegs((list) => list.map((sg) => (sg.id === id ? { ...sg, text } : sg)))
    const setTable = (id, table) => setSegs((list) => list.map((sg) => (sg.id === id ? { ...sg, table, text: tableText(table) } : sg)))

    /** 源码块里写出了完整的表格时转成表格块（离开这一块时才转，不打断输入）；返回新出现的第一张表 */
    const rescan = (id) => {
      const list = segsRef.current
      const i = list.findIndex((sg) => sg.id === id)
      if (i < 0 || list[i].type !== 'text') return null
      const parts = segment(list[i].text)
      if (!parts.some((p) => p.type === 'table')) return null
      parts[0] = { ...parts[0], id } // 前半段沿用原来的 id，文本框不重建
      const next = normalize([...list.slice(0, i), ...parts, ...list.slice(i + 1)])
      segsRef.current = next
      setSegs(next)
      return parts.find((p) => p.type === 'table')
    }

    const toSource = (id) => {
      setSegs((list) => list.map((sg) => (sg.id === id ? { ...sg, view: 'source' } : sg)))
      pendingFocus.current = { id, s: 0, e: 0 }
    }
    /** 源码改完切回表格：还是一张表就回到表格视图，否则按内容重新拆块 */
    const toGrid = (id) => {
      const list = segsRef.current
      const i = list.findIndex((sg) => sg.id === id)
      if (i < 0) return
      const parts = segment(list[i].text)
      if (parts.length === 1 && parts[0].type === 'table') {
        setSegs(list.map((sg) => (sg.id === id ? { ...sg, table: parts[0].table, view: 'grid' } : sg)))
        pendingFocus.current = { cell: true, id, r: 0, c: 0 }
      } else {
        setSegs(normalize([...list.slice(0, i), ...parts.map((p) => (p.type === 'text' ? p : { ...p })), ...list.slice(i + 1)]))
      }
    }
    const removeTable = (id) => {
      const list = segsRef.current
      const i = list.findIndex((sg) => sg.id === id)
      if (i < 0) return
      const next = normalize([...list.slice(0, i), mkSeg('text', ''), ...list.slice(i + 1)])
      setSegs(next)
      const prev = next[Math.max(0, i - 1)]
      pendingFocus.current = { id: prev.id, s: prev.text.length, e: prev.text.length }
    }

    /* ───── 工具栏：作用在光标所在的源码块（格子里只能用行内格式） ───── */
    const remember = (ev) => {
      const t = ev.currentTarget
      active.current = { id: Number(t.dataset.seg), s: t.selectionStart, e: t.selectionEnd, cell: false }
    }

    /** 在文本框 t 里把 old 换成 next：只替换变化的那一段，用浏览器原生插入，保留撤销记录 */
    const replaceIn = (t, next, s, e) => {
      const old = t.value
      let a = 0
      while (a < old.length && a < next.length && old[a] === next[a]) a++
      let b = 0
      while (b < old.length - a && b < next.length - a && old[old.length - 1 - b] === next[next.length - 1 - b]) b++
      const text = next.slice(a, next.length - b)
      t.focus({ preventScroll: true })
      t.setSelectionRange(a, old.length - b)
      let ok = false
      try {
        ok = document.execCommand(text ? 'insertText' : 'delete', false, text)
      } catch (err) {}
      if (ok && t.value === next) {
        t.setSelectionRange(s, e)
        return true
      }
      return false
    }

    const apply = (fn, tool) => {
      const el2 = document.activeElement
      // 光标在表格格子里：行内格式直接作用于格子；其他插到表格后面
      if (el2 && el2.classList.contains('md-cell')) {
        if (tool && tool.inline) {
          const [next, s, e] = fn(el2.value, el2.selectionStart, el2.selectionEnd)
          replaceIn(el2, next.replace(/\n/g, ' '), s, e)
          return
        }
        const list = segsRef.current
        const i = list.findIndex((sg) => sg.id === Number(el2.dataset.seg))
        const after = list[i + 1]
        if (after) active.current = { id: after.id, s: 0, e: 0, cell: false }
      }
      // 光标就在某个源码块里时以它为准；焦点在别处（比如媒体库弹窗）时用最后记下的位置
      if (el2 && el2.classList.contains('md-textarea')) active.current = { id: Number(el2.dataset.seg), s: el2.selectionStart, e: el2.selectionEnd, cell: false }
      let { id, s, e } = active.current
      let t = segEl(id)
      if (!t) {
        const first = segsRef.current.find((sg) => sg.type === 'text')
        id = first.id
        t = segEl(id)
        s = e = first.text.length
      }
      if (!t) return
      s = Math.min(s, t.value.length)
      e = Math.min(e, t.value.length)
      const [next, ns, ne] = fn(t.value, s, e)
      if (!replaceIn(t, next, ns, ne)) {
        setText(id, next)
        pendingFocus.current = { id, s: ns, e: ne }
      }
      active.current = { id, s: ns, e: ne, cell: false }
      // 插入的是表格：马上变成可编辑的表格，光标放到第一个表头格
      if (tool && tool.table) {
        setTimeout(() => {
          const tb = rescan(id)
          if (tb) pendingFocus.current = { cell: true, id: tb.id, r: 0, c: 0 }
        })
      }
    }

    /* ───── 源码块按键 ───── */
    const onKey = (ev, seg) => {
      const t = ev.currentTarget
      const mod = ev.ctrlKey || ev.metaKey
      const stop = () => {
        ev.preventDefault()
        ev.stopPropagation()
      }
      const run = (fn) => {
        remember(ev)
        apply(fn)
      }
      if (mod && !ev.shiftKey && !ev.altKey) {
        const tool = { b: 'b', i: 'i', k: 'link' }[ev.key.toLowerCase()]
        if (tool) {
          stop()
          run(TOOLS.find((x) => x.k === tool).run)
        }
        return
      }
      // 上下方向键越过块的边界：跳到相邻的块
      const list = segsRef.current
      const idx = list.findIndex((sg) => sg.id === seg.id)
      if (ev.key === 'ArrowUp' && !ev.shiftKey && !mod && t.selectionStart === t.selectionEnd && !t.value.slice(0, t.selectionStart).includes('\n') && idx > 0) {
        stop()
        const prev = list[idx - 1]
        if (prev.type === 'table' && prev.view === 'grid') focusCell(prev.id, prev.table.rows.length - 1, 0)
        else focusText(prev.id, 'end')
        return
      }
      if (ev.key === 'ArrowDown' && !ev.shiftKey && !mod && t.selectionStart === t.selectionEnd && !t.value.slice(t.selectionEnd).includes('\n') && idx < list.length - 1) {
        stop()
        const nxt = list[idx + 1]
        if (nxt.type === 'table' && nxt.view === 'grid') focusCell(nxt.id, 0, 0)
        else focusText(nxt.id, 0)
        return
      }
      if (ev.key === 'Tab' && !mod && !ev.altKey) {
        stop()
        if (ev.shiftKey) {
          run((v, s, e) => {
            const start = v.lastIndexOf('\n', s - 1) + 1
            const block = v.slice(start, e)
            const first = (block.match(/^ {1,2}/) || [''])[0].length
            const out = block.replace(/^ {1,2}/gm, '')
            return [v.slice(0, start) + out + v.slice(e), Math.max(start, s - first), e - (block.length - out.length)]
          })
        } else if (t.selectionStart !== t.selectionEnd && t.value.slice(t.selectionStart, t.selectionEnd).includes('\n')) {
          run((v, s, e) => {
            const start = v.lastIndexOf('\n', s - 1) + 1
            const out = v.slice(start, e).replace(/^/gm, '  ')
            return [v.slice(0, start) + out + v.slice(e), s + 2, start + out.length]
          })
        } else {
          run((v, s, e) => ops.insert(v, s, e, '  '))
        }
        return
      }
      // 列表里回车：自动续写下一项；空项回车结束列表
      if (ev.key === 'Enter' && !ev.shiftKey && !mod && !ev.isComposing && t.selectionStart === t.selectionEnd) {
        const s = t.selectionStart
        const lineStart = t.value.lastIndexOf('\n', s - 1) + 1
        const line = t.value.slice(lineStart, s)
        const m = line.match(/^(\s*)([-*+]|(\d+)\.|>)\s(\[[ xX]\]\s)?/)
        if (!m) return
        stop()
        if (line.trim() === m[0].trim()) {
          run((v) => [v.slice(0, lineStart) + v.slice(s), lineStart, lineStart])
          return
        }
        const marker = m[3] ? `${parseInt(m[3], 10) + 1}.` : m[2]
        run((v, s2, e2) => ops.insert(v, s2, e2, `\n${m[1]}${marker} ${m[4] ? '[ ] ' : ''}`))
      }
    }

    /** 表格第一行按上 / 最后一行按下：离开表格 */
    const onCellKey = (dir, seg) => {
      const list = segsRef.current
      const idx = list.findIndex((sg) => sg.id === seg.id)
      const target = list[dir === 'up' ? idx - 1 : idx + 1]
      if (target) focusText(target.id, dir === 'up' ? 'end' : 0)
    }

    const onFocusSeg = (id, cell) => {
      if (cell) active.current = { ...active.current, cell: true }
      else active.current = { ...active.current, id, cell: false }
    }
    const onBlurSeg = (id, ev) => {
      // 点工具栏、菜单不算离开；真正离开这一块时把写好的表格转成表格块
      const to = ev.relatedTarget
      if (to && to.closest && to.closest('.md-toolbar')) return
      setTimeout(() => rescan(id))
    }

    // 分屏时左右按比例互相跟随滚动。被带动的一侧也会触发滚动事件，
    // 记下是谁在带动，短时间内忽略另一侧的回声，避免来回抖动
    const scrollLead = useRef({ side: '', until: 0 })
    const follow = (from, to, side) => {
      if (!from || !to || mode !== 'split') return
      const now = Date.now()
      const lead = scrollLead.current
      if (lead.side && lead.side !== side && now < lead.until) return
      scrollLead.current = { side, until: now + 120 }
      const ratio = from.scrollTop / Math.max(1, from.scrollHeight - from.clientHeight)
      to.scrollTop = ratio * (to.scrollHeight - to.clientHeight)
    }
    const syncScroll = () => follow(src.current, pane.current, 'src')
    const syncFromPreview = () => follow(pane.current, src.current, 'pane')

    // 预览里的标签页可以点击切换
    const onPreviewClick = (ev) => {
      const btn = ev.target.closest('.md-tabs-nav button')
      if (!btn) return
      const tabs = btn.closest('.md-tabs')
      const buttons = Array.from(btn.parentNode.children)
      const i = buttons.indexOf(btn)
      buttons.forEach((b, j) => b.setAttribute('aria-selected', String(i === j)))
      tabs.querySelectorAll(':scope > .md-tab').forEach((p, j) => (j === i ? p.removeAttribute('hidden') : p.setAttribute('hidden', '')))
    }

    const pickImages = (items) => {
      const list = items.map((m) => `![${(m.alt || m.title || '').replace(/[[\]]/g, '')}](${m.url})`)
      apply((v, s, e) => ops.block(v, s, e, list.join('\n\n')))
    }
    const pickFile = ([m]) => {
      if (!m) return
      const meta = [m.filesizeHumanReadable].filter(Boolean).join(' · ')
      apply((v, s, e) => ops.block(v, s, e, `:::download ${m.url}\n${m.title || m.filename || '文件'}\n${meta ? `信息: ${m.filename} · ${meta}\n` : ''}:::`))
    }

    // 工具栏按钮按下时不抢走焦点，插入位置就是光标所在
    const keep = (ev) => ev.preventDefault()
    const toolbar = el(
      'div',
      { className: 'md-toolbar', role: 'toolbar', 'aria-label': 'Markdown 工具栏' },
      TOOLS.map((tool, i) => {
        if (tool === '|') return el('span', { key: `sep${i}`, className: 'md-sep' })
        if (tool.media) {
          return el('button', { key: tool.k, type: 'button', className: 'md-tool', title: tool.title, disabled: mode === 'preview', onMouseDown: keep, onClick: () => openMedia('image', pickImages) }, tool.label)
        }
        if (tool.menu) {
          const open = menu === tool.k
          return el(
            'span',
            { key: tool.k, className: 'md-menu-wrap' },
            el('button', { type: 'button', className: 'md-tool' + (open ? ' is-open' : ''), title: tool.title, disabled: mode === 'preview', 'aria-expanded': open, onMouseDown: keep, onClick: () => setMenu(open ? '' : tool.k) }, tool.label + ' ▾'),
            open &&
              el(
                'div',
                { className: 'md-menu' },
                tool.menu.map((item) =>
                  el(
                    'button',
                    {
                      key: item.key,
                      type: 'button',
                      className: `md-menu-item is-${item.key}`,
                      onMouseDown: keep,
                      onClick: () => {
                        setMenu('')
                        if (item.media) openMedia('file', pickFile)
                        else apply(item.run, item)
                      },
                    },
                    iconHtml(item.icon, 'md-menu-icon'),
                    item.label
                  )
                )
              )
          )
        }
        return el('button', { key: tool.k, type: 'button', className: 'md-tool', title: tool.title, style: tool.style, disabled: mode === 'preview', onMouseDown: keep, onClick: () => apply(tool.run, tool) }, tool.label)
      }),
      el(
        'span',
        { className: 'md-modes' },
        [
          ['write', '编辑'],
          ['split', '分屏'],
          ['preview', '预览'],
        ].map(([m, label]) => el('button', { key: m, type: 'button', className: 'md-mode' + (mode === m ? ' is-active' : ''), 'aria-pressed': mode === m, onClick: () => setMode(m) }, label)),
        el('button', { type: 'button', className: 'md-mode' + (full ? ' is-active' : ''), title: full ? '退出全屏（Esc）' : '全屏写作', onClick: () => setFull(!full) }, full ? '退出全屏' : '全屏'),
        el('button', { type: 'button', className: 'md-mode md-help-btn' + (help ? ' is-active' : ''), title: '语法速查', onClick: () => setHelp(!help) }, '?')
      )
    )

    // 传给子块的回调保持同一个引用，子块才能跳过重画；实际调用的总是最新的函数
    const latest = useRef({})
    latest.current = { setText, setTable, toSource, toGrid, removeTable, onCellKey, onFocusSeg, onBlurSeg, onKey, remember }
    const cb = useMemo(() => {
      const o = { noop: () => {} }
      Object.keys(latest.current).forEach((k) => (o[k] = (...a) => latest.current[k](...a)))
      return o
    }, [])
    const layout = `${mode}${full ? '-full' : ''}`

    // 编辑区宽度变化（拖窗口、开关侧栏）时重新量所有高度
    useEffect(() => {
      const box = src.current
      if (!box || !window.ResizeObserver) return
      let w = box.clientWidth
      const ro = new ResizeObserver(() => {
        if (box.clientWidth === w) return
        w = box.clientWidth
        box.querySelectorAll('.md-textarea, .md-cell').forEach(autoSize)
      })
      ro.observe(box)
      return () => ro.disconnect()
    }, [mode])

    const lines = value ? value.split('\n').length : 0
    const chars = value.replace(/\s/g, '').length
    const empty = segs.length === 1 && !segs[0].text

    const blocks = segs.map((sg) => {
      if (sg.type === 'table' && sg.view === 'grid') {
        return el(TableBlockM, { key: sg.id, seg: sg, layout, onTable: cb.setTable, onSource: cb.toSource, onRemove: cb.removeTable, onCellKey: cb.onCellKey, onFocusSeg: cb.onFocusSeg })
      }
      const text = el(TextBlockM, {
        key: sg.id,
        seg: sg,
        layout,
        placeholder: empty ? '用 Markdown 写点什么… 工具栏可以插入提示框、代码块、表格、折叠内容等' : '',
        onText: cb.setText,
        onKey: cb.onKey,
        onFocusSeg: cb.onFocusSeg,
        onBlurSeg: sg.type === 'table' ? cb.noop : cb.onBlurSeg,
        onSel: cb.remember,
      })
      if (sg.type !== 'table') return text
      // 表格的源码视图
      return el(
        'div',
        { key: sg.id, className: 'md-tbl-src' },
        el('div', { className: 'md-tbl-bar' }, el('span', { className: 'md-tbl-tag' }, '表格源码'), el('span', { className: 'md-tbl-space' }), el('button', { type: 'button', className: 'md-tbl-btn', onMouseDown: keep, onClick: () => cb.toGrid(sg.id) }, '表格视图')),
        text
      )
    })

    return el(
      'div',
      { ref: root, className: `md-editor is-${mode}${full ? ' is-fullscreen' : ''}` },
      toolbar,
      help && el('div', { className: 'md-help' }, HELP.map(([code, text]) => el('div', { key: code }, el('code', null, code), el('span', null, text)))),
      el(
        'div',
        { className: 'md-panes' },
        mode !== 'preview' &&
          el(
            'div',
            {
              ref: src,
              className: 'md-src',
              onScroll: syncScroll,
              // 点到下方空白处：光标放到最后
              onMouseDown: (ev) => {
                if (ev.target !== ev.currentTarget) return
                ev.preventDefault()
                const last = segsRef.current[segsRef.current.length - 1]
                focusText(last.id, 'end')
              },
            },
            blocks
          ),
        mode !== 'write' &&
          el('div', {
            ref: pane,
            className: 'md-pane prose md-preview',
            onClick: onPreviewClick,
            onScroll: syncFromPreview,
            dangerouslySetInnerHTML: { __html: preview || '<p class="md-empty">还没有内容</p>' },
          })
      ),
      el('div', { className: 'md-status' }, el('span', null, `${chars} 字 · ${lines} 行`), el('span', null, 'Markdown · 点 ? 看组件写法'))
    )
  }

  /* ═════════════ 挂到经典编辑页 ═════════════ */
  function mount() {
    const root = document.getElementById('meowdown-md-root')
    const source = document.getElementById('meowdown-md-source')
    const content = document.getElementById('content')
    if (!root || !source || !content) return

    // 旧文章（不是用这个编辑器写的）没改动就不提交 Markdown，原样保留 HTML
    const markName = () => source.setAttribute('name', 'meowdown_md')
    if (source.dataset.markdown === '1') markName()

    const onChange = (md, html) => {
      markName()
      source.value = md
      content.value = html
    }
    const api = {}
    const app = el(MarkdownEditor, { initial: source.value, onChange, api })
    if (wp.element.createRoot) wp.element.createRoot(root).render(app)
    else wp.element.render(app, root)

    // 发布、保存草稿、预览更改都会提交表单：提交前先写入最新内容
    const form = document.getElementById('post')
    if (form) form.addEventListener('submit', () => api.flush && api.flush(), true)

    // 自动保存时一起带上 Markdown 原文，否则草稿自动保存后原文会落后于 HTML
    if (window.jQuery) {
      jQuery(document).on('before-autosave', (ev, data) => {
        if (api.flush) {
          api.flush()
          if (data && typeof data === 'object') data.content = content.value
        }
        if (source.getAttribute('name') && data && typeof data === 'object') data.meowdown_md = data.post_content_filtered = source.value
      })
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount)
  else mount()
})()
