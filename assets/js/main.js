/* Meowdown 主题脚本：明暗切换、导航、代码块增强、目录、点赞、图片查看 */
;(() => {
  const $ = (s, root = document) => root.querySelector(s)
  const $$ = (s, root = document) => Array.from(root.querySelectorAll(s))
  const CFG = window.MEOWDOWN || {}
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches

  /* ───────── 明暗主题 ───────── */
  const root = document.documentElement
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-theme-toggle]')) return
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark'
    root.dataset.theme = next
    try {
      localStorage.setItem('meowdown-theme', next)
    } catch (err) {
      /* 隐私模式下忽略 */
    }
  })

  /* ───────── 导航：移动端菜单、站点下拉 ───────── */
  const nav = $('#site-nav')
  const navToggle = $('[data-nav-toggle]')
  navToggle?.addEventListener('click', () => {
    const open = nav.classList.toggle('open')
    navToggle.setAttribute('aria-expanded', String(open))
  })
  const closeMenus = (except) => {
    $$('.more.open').forEach((m) => {
      if (m === except) return
      m.classList.remove('open')
      $('[data-more]', m)?.setAttribute('aria-expanded', 'false')
    })
  }
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-more]')
    const box = btn?.parentElement
    closeMenus(box)
    if (btn) {
      const open = box.classList.toggle('open')
      btn.setAttribute('aria-expanded', String(open))
    }
  })
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeMenus()
      nav?.classList.remove('open')
      navToggle?.setAttribute('aria-expanded', 'false')
    }
    // Ctrl / ⌘ + K 聚焦搜索
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      const input = $('.search input')
      if (input && input.offsetParent) {
        e.preventDefault()
        input.focus()
        input.select()
      }
    }
  })

  /* ───────── 回到顶部 ───────── */
  const toTop = $('[data-to-top]')
  if (toTop) {
    const onScroll = () => toTop.classList.toggle('on', scrollY > 600)
    addEventListener('scroll', onScroll, { passive: true })
    onScroll()
    toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }))
  }

  const prose = $('[data-prose]')

  /* ───────── 代码高亮（轻量通用分词，不依赖第三方库） ───────── */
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

  /* ───────── Mermaid：检测到图表时才加载 ───────── */
  let mermaidLoading
  function renderMermaid(nodes) {
    if (!nodes.length || !CFG.mermaidUrl) return
    mermaidLoading =
      mermaidLoading ||
      new Promise((resolve, reject) => {
        const s = document.createElement('script')
        s.src = CFG.mermaidUrl
        s.onload = () => resolve(window.mermaid?.default || window.mermaid)
        s.onerror = reject
        document.head.appendChild(s)
      })
    mermaidLoading
      .then((mermaid) => {
        mermaid.initialize({ startOnLoad: false, securityLevel: 'strict', theme: root.dataset.theme === 'dark' ? 'dark' : 'default', fontFamily: 'inherit' })
        return mermaid.run({ nodes })
      })
      .catch((err) => console.warn('[meowdown] mermaid 渲染失败', err))
  }

  /* ───────── 代码块增强 ───────── */
  function enhanceCode(scope) {
    const mermaidNodes = []
    $$('pre', scope).forEach((pre) => {
      if (pre.closest('.codebox') || pre.classList.contains('mermaid')) return
      const code = pre.querySelector('code') || pre
      const lang = langOf(code) || langOf(pre)

      if (lang === 'mermaid') {
        const box = document.createElement('div')
        box.className = 'mermaid-box'
        const div = document.createElement('div')
        div.className = 'mermaid'
        div.textContent = code.textContent
        box.appendChild(div)
        pre.replaceWith(box)
        mermaidNodes.push(div)
        return
      }

      const raw = code.textContent.replace(/\n$/, '')
      const title = pre.dataset.title || code.dataset.title || pre.getAttribute('title') || ''
      const marked = parseLines(pre.dataset.line || code.dataset.line)
      const lineCount = raw.split('\n').length

      // 已被插件高亮过（含子元素）就保留原样，只加外框
      if (code.children.length === 0) {
        // 没标语言的代码块只分行，不猜语法，避免把普通文本误高亮
        const lines = lang && !/^(text|txt|plain|plaintext|log|output)$/.test(lang) ? toLines(tokenize(raw, lang)) : toLines([['', raw]])
        code.innerHTML = lines.map((html, i) => `<span class="ln${marked.has(i + 1) ? ' hl' : ''}" data-n="${i + 1}">${html || ' '}</span>`).join('')
      }

      const box = document.createElement('div')
      box.className = 'codebox' + (lineCount > 3 && code.querySelector('.ln') ? ' numbered' : '')
      const bar = document.createElement('div')
      bar.className = 'bar'
      bar.innerHTML = `<span class="lang">${escapeHtml(lang || 'text')}</span>${title ? `<span class="title">${escapeHtml(title)}</span>` : ''}<button type="button">复制</button>`
      pre.replaceWith(box)
      box.append(bar, pre)

      const btn = bar.querySelector('button')
      btn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(raw)
          btn.textContent = '已复制'
        } catch (err) {
          btn.textContent = '复制失败'
        }
        setTimeout(() => (btn.textContent = '复制'), 1400)
      })

      if (lineCount > 30) {
        box.classList.add('collapsed')
        const more = document.createElement('button')
        more.type = 'button'
        more.className = 'expand'
        more.textContent = `展开全部 ${lineCount} 行`
        more.addEventListener('click', () => {
          const collapsed = box.classList.toggle('collapsed')
          more.textContent = collapsed ? `展开全部 ${lineCount} 行` : '收起'
          if (collapsed) box.scrollIntoView({ block: 'nearest' })
        })
        box.appendChild(more)
      }
    })
    // 也支持直接写 <div class="mermaid">
    $$('.mermaid:not([data-processed])', scope).forEach((n) => mermaidNodes.includes(n) || mermaidNodes.push(n))
    renderMermaid(mermaidNodes)
  }

  if (prose) {
    enhanceCode(prose)

    // 外链新窗口打开
    $$('a[href^="http"]', prose).forEach((a) => {
      if (a.host !== location.host) {
        a.target = '_blank'
        a.rel = 'noopener'
      }
    })
  }
  $$('.comment-list .text').forEach((el) => enhanceCode(el))

  /* ───────── 文章目录 + 阅读进度 ───────── */
  const toc = $('[data-toc]')
  if (toc && prose) {
    // 以文章里出现的最高一级标题为第一层，下一级为第二层
    const all = $$('h1[id], h2[id], h3[id]', prose)
    const top = Math.min(...all.map((h) => Number(h.tagName[1])))
    const heads = all.filter((h) => Number(h.tagName[1]) <= top + 1)
    if (heads.length >= 2) {
      const list = $('ol', toc)
      heads.forEach((h) => {
        const li = document.createElement('li')
        if (Number(h.tagName[1]) > top) li.className = 'sub'
        const a = document.createElement('a')
        a.href = `#${h.id}`
        a.textContent = h.textContent.replace(/^#/, '').trim()
        li.appendChild(a)
        list.appendChild(li)
      })
      toc.hidden = false
      const links = $$('a', list)
      const bar = $('[data-progress]', toc)
      const article = prose.closest('.article') || prose
      let ticking = false
      const update = () => {
        ticking = false
        const offset = 120
        let current = 0
        heads.forEach((h, i) => {
          if (h.getBoundingClientRect().top - offset <= 0) current = i
        })
        links.forEach((a, i) => a.classList.toggle('on', i === current))
        const r = article.getBoundingClientRect()
        const total = r.height - innerHeight + offset
        const pct = total > 0 ? Math.min(100, Math.max(0, ((offset - r.top) / total) * 100)) : 100
        if (bar) bar.style.width = `${pct}%`
      }
      addEventListener('scroll', () => {
        if (!ticking) {
          ticking = true
          requestAnimationFrame(update)
        }
      }, { passive: true })
      update()
    }
  }

  /* ───────── 点赞 ───────── */
  const likeBtn = $('[data-like]')
  if (likeBtn && CFG.ajax) {
    const id = likeBtn.dataset.like
    const KEY = 'meowdown-liked'
    const read = () => {
      try {
        return JSON.parse(localStorage.getItem(KEY) || '[]')
      } catch (err) {
        return []
      }
    }
    const write = (list) => {
      try {
        localStorage.setItem(KEY, JSON.stringify(list.slice(-500)))
      } catch (err) {
        /* 忽略 */
      }
    }
    likeBtn.classList.toggle('on', read().includes(id))
    likeBtn.addEventListener('click', async () => {
      const liked = read().includes(id)
      const num = $('[data-like-num]', likeBtn)
      likeBtn.disabled = true
      try {
        const body = new FormData()
        body.append('action', 'meowdown_like')
        body.append('nonce', CFG.nonce)
        body.append('id', id)
        if (liked) body.append('undo', '1')
        const res = await fetch(CFG.ajax, { method: 'POST', body, credentials: 'same-origin' })
        const json = await res.json()
        if (!json.success) throw new Error('like failed')
        num.textContent = json.data.likes
        write(liked ? read().filter((x) => x !== id) : [...read(), id])
        likeBtn.classList.toggle('on', !liked)
        if (!liked) {
          likeBtn.classList.remove('pop')
          void likeBtn.offsetWidth
          likeBtn.classList.add('pop')
          document.dispatchEvent(new CustomEvent('meowdown:like'))
        }
      } catch (err) {
        console.warn('[meowdown] 点赞失败', err)
      } finally {
        likeBtn.disabled = false
      }
    })
  }

  /* ───────── 图片查看 ───────── */
  if (prose) {
    const style = document.createElement('style')
    style.textContent =
      '.zoom{position:fixed;inset:0;z-index:90;display:grid;place-items:center;padding:24px;background:rgb(20 16 24 / .82);backdrop-filter:blur(4px);cursor:zoom-out;animation:in .15s ease-out}' +
      '.zoom img{max-width:100%;max-height:100%;border-radius:12px;box-shadow:0 20px 60px rgb(0 0 0 / .4)}.prose img{cursor:zoom-in}.prose a img{cursor:pointer}'
    document.head.appendChild(style)
    prose.addEventListener('click', (e) => {
      const img = e.target.closest('img')
      if (!img || img.closest('a')) return
      const layer = document.createElement('div')
      layer.className = 'zoom'
      const big = document.createElement('img')
      big.src = img.currentSrc || img.src
      big.alt = img.alt || ''
      layer.appendChild(big)
      const close = () => {
        layer.remove()
        removeEventListener('keydown', onKey)
      }
      const onKey = (ev) => ev.key === 'Escape' && close()
      layer.addEventListener('click', close)
      addEventListener('keydown', onKey)
      document.body.appendChild(layer)
    })
  }
})()
