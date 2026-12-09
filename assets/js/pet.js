/* 网页宠物
 * 行为：发呆 / 散步 / 睡觉 / 伸懒腰 / 追鼠标；点击说话，拖起来能扔，落地会弹一下
 * 形象：默认内置原创 SVG 小猫；在「外观 → 自定义 → 网页宠物」上传图片即可替换（朝右绘制）
 */
;(() => {
  const CFG = window.MEOWDOWN_PET || {}
  const NAME = CFG.name || '小猫'
  const SKIN = CFG.skin || {}
  const useImages = Boolean(SKIN.idle || SKIN.walk || SKIN.sleep || SKIN.drag)
  const W = Math.min(240, Math.max(60, Number(CFG.size) || 100))
  let H = Math.round(W * 0.83)
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches
  const LINES = CFG.lines && CFG.lines.length ? CFG.lines : ['喵？', `我是${NAME}`, '摸摸头 ♥']

  const css = `
  .pet { position: fixed; left: 0; bottom: 0; z-index: 40; width: ${W}px; height: ${useImages ? 'auto' : H + 'px'}; pointer-events: none; will-change: transform; }
  .pet-img { display: block; width: 100%; height: auto; pointer-events: auto; cursor: grab; touch-action: none; user-select: none; -webkit-user-drag: none; transform-origin: 50% 100%; }
  .pet.walk .pet-img { animation: pet-bob .18s ease-in-out infinite alternate; }
  .pet.drag .pet-img { cursor: grabbing; }
  .pet[hidden] { display: none; }
  .pet-flip { width: 100%; height: 100%; transform-origin: 50% 100%; transition: rotate .1s; }
  .pet.left .pet-flip { transform: scaleX(-1); }
  .pet svg { display: block; overflow: visible; pointer-events: visiblePainted; cursor: grab; touch-action: none; }
  .pet.drag svg { cursor: grabbing; }
  .pet .ink { stroke: #3a3140; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
  .pet .fur { fill: #fffdfd; } .pet .fur2 { fill: #e9e3ec; } .pet .patch { fill: #c9c0cf; }
  .pet .tail, .pet .leg, .pet .head, .pet .torso, .pet .eyes { transform-box: fill-box; }
  .pet .tail { transform-origin: 100% 100%; animation: pet-tail 2.4s ease-in-out infinite; }
  .pet .leg { transform-origin: 50% 0; transition: transform .25s; }
  .pet .head { transform-origin: 30% 90%; transition: transform .4s; }
  .pet .torso { transform-origin: 50% 100%; transition: transform .4s; }
  .pet .eyes { transform-origin: 50% 50%; animation: pet-blink 4.2s infinite; }
  .pet .closed, .pet .zzz { opacity: 0; transition: opacity .3s; }
  .pet.walk .l1, .pet.walk .l4 { animation: pet-step .36s ease-in-out infinite; }
  .pet.walk .l2, .pet.walk .l3 { animation: pet-step .36s ease-in-out infinite reverse; }
  .pet.walk .torso { animation: pet-bob .18s ease-in-out infinite alternate; }
  .pet.run .leg { animation-duration: .2s !important; }
  .pet.tilt .head { transform: rotate(-9deg); }
  .pet.sleep .leg { transform: translateY(-12px); }
  .pet.sleep .torso { transform: translateY(7px) scaleY(.92); }
  .pet.sleep .head { transform: translate(-4px, 4px) rotate(8deg); }
  .pet.sleep .eyes { opacity: 0; animation: none; } .pet.sleep .closed { opacity: 1; }
  .pet.sleep .tail { animation-duration: 6s; }
  .pet.sleep .zzz { opacity: 1; } .pet .zzz text { animation: pet-z 2.4s ease-in infinite; } .pet .zzz text:nth-child(2) { animation-delay: -.8s; } .pet .zzz text:nth-child(3) { animation-delay: -1.6s; }
  .pet.stretch .torso { animation: pet-stretch 1.4s ease-in-out; }
  .pet.drag .leg { transform: rotate(10deg) translateY(3px); } .pet.drag .l1, .pet.drag .l3 { transform: rotate(-10deg) translateY(3px); }
  .pet.drag .tail { animation: none; transform: rotate(-60deg); }
  .pet.drag .eyes { animation: none; transform: scale(1.25); }
  .pet.land .pet-flip { animation: pet-land .35s ease-out; }
  .pet-bubble { position: absolute; left: 50%; bottom: calc(100% + 6px); translate: -50% 0; padding: 5px 12px; border-radius: 12px; white-space: nowrap; font-size: 13px; color: var(--ink, #2a2230); background: var(--paper, #fff); border: 1px solid var(--line, #ece4e8); box-shadow: 0 6px 18px rgb(42 34 48 / .12); opacity: 0; scale: .8; transition: opacity .2s, scale .2s; pointer-events: none; }
  .pet-bubble::after { content: ''; position: absolute; left: 50%; top: 100%; width: 8px; height: 8px; translate: -50% -50%; rotate: 45deg; background: inherit; border: inherit; border-top: 0; border-left: 0; }
  .pet-bubble.on { opacity: 1; scale: 1; }
  .pet-heart { position: absolute; left: 50%; top: 10px; color: var(--accent, #d9548c); font-size: 16px; pointer-events: none; animation: pet-heart .9s ease-out forwards; }
  @keyframes pet-tail { 0%, 100% { transform: rotate(-6deg); } 50% { transform: rotate(14deg); } }
  @keyframes pet-blink { 0%, 94%, 100% { transform: scaleY(1); } 97% { transform: scaleY(.1); } }
  @keyframes pet-step { 0%, 100% { transform: rotate(22deg); } 50% { transform: rotate(-22deg); } }
  @keyframes pet-bob { to { transform: translateY(-2px); } }
  @keyframes pet-stretch { 0%, 100% { transform: none; } 40%, 60% { transform: scaleX(1.12) scaleY(.88); } }
  @keyframes pet-land { 0% { transform: var(--flip) scale(1.15, .8); } 60% { transform: var(--flip) scale(.95, 1.06); } 100% { transform: var(--flip); } }
  @keyframes pet-z { 0% { opacity: 0; transform: translate(0, 0); } 30% { opacity: 1; } 100% { opacity: 0; transform: translate(10px, -18px); } }
  @keyframes pet-heart { from { opacity: 1; transform: translate(-50%, 0) scale(.6); } to { opacity: 0; transform: translate(-50%, -40px) scale(1.2); } }
  .pet { --flip: scaleX(1); } .pet.left { --flip: scaleX(-1); }
  @media (prefers-reduced-motion: reduce) { .pet * { animation: none !important; transition: none !important; } }
  @media (max-width: 640px) { .pet-flip, .pet-bubble { zoom: .7; } }
  `

  // 朝右的猫；朝左时整体水平翻转
  const svg = `
  <svg viewBox="0 0 120 100" width="${W}" height="${H}" aria-label="网页宠物${NAME}" role="img">
    <defs><clipPath id="pet-body-clip"><ellipse cx="58" cy="66" rx="34" ry="18"/></clipPath></defs>
    <ellipse cx="60" cy="95" rx="38" ry="4" fill="rgb(42 34 48 / .12)"/>
    <rect class="leg l2 fur2 ink" x="44" y="74" width="10" height="19" rx="5"/>
    <rect class="leg l4 fur2 ink" x="80" y="74" width="10" height="19" rx="5"/>
    <rect class="leg l1 fur ink" x="33" y="74" width="10" height="19" rx="5"/>
    <rect class="leg l3 fur ink" x="69" y="74" width="10" height="19" rx="5"/>
    <g class="torso">
      <g class="tail">
        <path d="M30 66 C14 64 9 50 15 38" fill="none" stroke="#3a3140" stroke-width="10" stroke-linecap="round"/>
        <path d="M30 66 C14 64 9 50 15 38" fill="none" stroke="#c9c0cf" stroke-width="4.5" stroke-linecap="round"/>
      </g>
      <ellipse class="fur ink" cx="58" cy="66" rx="34" ry="18"/>
      <g clip-path="url(#pet-body-clip)"><ellipse class="patch" cx="46" cy="52" rx="16" ry="8"/><ellipse class="patch" cx="30" cy="62" rx="6" ry="9"/></g>
      <ellipse cx="58" cy="66" rx="34" ry="18" fill="none" class="ink"/>
      <g class="head">
        <path class="patch ink" d="M72 40 L74 21 L88 32 Z"/>
        <path class="fur ink" d="M93 31 L106 21 L108 40 Z"/>
        <path d="M76 34 L77 26 L83 31 Z" fill="#f6c3d6"/><path d="M97 31 L104 26 L104 35 Z" fill="#f6c3d6"/>
        <ellipse class="fur ink" cx="90" cy="49" rx="22" ry="18.5"/>
        <path class="patch" d="M74 40 Q80 31 89 31 Q86 38 80 44 Q76 44 74 40 Z"/>
        <path d="M89 31 C86 20 97 17 97 24" fill="none" class="ink" stroke-width="2.4"/>
        <g class="eyes"><ellipse cx="83" cy="49" rx="2.4" ry="3.2" fill="#3a3140"/><ellipse cx="98" cy="49" rx="2.4" ry="3.2" fill="#3a3140"/></g>
        <g class="closed" fill="none" stroke="#3a3140" stroke-width="2" stroke-linecap="round"><path d="M80 50 q3 2.4 6 0"/><path d="M95 50 q3 2.4 6 0"/></g>
        <ellipse cx="78.5" cy="56" rx="4" ry="2.4" fill="#f9b3cc" opacity=".7"/><ellipse cx="102.5" cy="56" rx="4" ry="2.4" fill="#f9b3cc" opacity=".7"/>
        <path d="M87 55 q1.75 2.2 3.5 0 q1.75 2.2 3.5 0" fill="none" stroke="#3a3140" stroke-width="1.8" stroke-linecap="round"/>
      </g>
    </g>
    <g class="zzz" font-family="Consolas, monospace" font-weight="700" fill="#9a8fb0"><text x="104" y="26" font-size="11">z</text><text x="110" y="18" font-size="9">z</text><text x="114" y="10" font-size="7">z</text></g>
  </svg>`

  document.head.insertAdjacentHTML('beforeend', `<style>${css}</style>`)
  const el = document.createElement('div')
  el.className = 'pet left'
  el.innerHTML = `<div class="pet-bubble" role="status"></div><div class="pet-flip">${useImages ? `<img class="pet-img" alt="网页宠物${NAME}" draggable="false">` : svg}</div>`
  document.body.appendChild(el)
  const bubble = el.querySelector('.pet-bubble')
  const flip = el.querySelector('.pet-flip')
  const svgEl = el.querySelector('svg, .pet-img')
  // 自定义形象：每个状态一张图，缺的用「站立」那张（再缺就用任意一张）
  const fallbackSkin = SKIN.idle || SKIN.walk || SKIN.sleep || SKIN.drag
  const skinFor = (s) => {
    const key = s === 'run' ? 'walk' : s === 'fall' ? 'drag' : s === 'stretch' ? 'idle' : s
    return SKIN[key] || fallbackSkin
  }
  if (useImages) {
    svgEl.src = fallbackSkin
    svgEl.addEventListener('load', () => (H = el.offsetHeight || H))
  }

  // ── 状态 ──
  let x = Math.max(10, innerWidth * 0.72)
  let y = 0
  let vy = 0
  let dir = -1
  let state = 'idle'
  let target = x
  let speed = 45
  let until = 0
  let pokes = 0
  let pokeTimer = 0
  let bubbleTimer = 0
  const MOVE = ['walk', 'run']
  const maxX = () => innerWidth - W - 8
  const rand = (a, b) => a + Math.random() * (b - a)
  const now = () => performance.now()

  const setState = (s, ms = 0) => {
    state = s
    until = ms ? now() + ms : 0
    el.classList.remove('walk', 'run', 'sleep', 'tilt', 'stretch', 'drag')
    if (s === 'walk') el.classList.add('walk')
    if (s === 'run') el.classList.add('walk', 'run')
    if (s === 'sleep') el.classList.add('sleep')
    if (s === 'stretch') el.classList.add('stretch')
    if (s === 'drag') el.classList.add('drag')
    if (s === 'idle' && Math.random() < 0.4) el.classList.add('tilt')
    if (useImages) {
      const src = skinFor(s)
      if (src && svgEl.getAttribute('src') !== src) svgEl.src = src
    }
  }
  const say = (text, ms = 2200) => {
    bubble.textContent = text
    bubble.classList.add('on')
    clearTimeout(bubbleTimer)
    bubbleTimer = setTimeout(() => bubble.classList.remove('on'), ms)
  }
  const heart = () => {
    const h = document.createElement('span')
    h.className = 'pet-heart'
    h.textContent = '♥'
    el.appendChild(h)
    h.addEventListener('animationend', () => h.remove())
  }
  const goTo = (tx, fast = false) => {
    target = Math.min(maxX(), Math.max(8, tx))
    speed = fast ? 170 : 45
    setState(fast ? 'run' : 'walk')
  }

  // 随机决定下一件事
  const next = () => {
    if (reduce) return setState(Math.random() < 0.7 ? 'idle' : 'sleep', rand(4000, 9000))
    const r = Math.random()
    if (r < 0.4) {
      let tx = rand(8, maxX())
      if (Math.abs(tx - x) < 120) tx = x + (tx > x ? 160 : -160)
      goTo(tx)
    } else if (r < 0.78) setState('idle', rand(2000, 5000))
    else if (r < 0.9) setState('sleep', rand(9000, 16000))
    else setState('stretch', 1400)
  }

  // ── 主循环 ──
  let last = now()
  const tick = (t) => {
    const dt = Math.min(0.05, (t - last) / 1000)
    last = t
    if (MOVE.includes(state)) {
      const d = target - x
      dir = Math.sign(d) || dir
      const step = speed * dt
      if (Math.abs(d) <= step) {
        x = target
        if (state === 'run' && Math.random() < 0.5) say('抓到了！', 1400)
        setState('idle', rand(1500, 3500))
      } else x += step * dir
    } else if (state === 'fall') {
      vy += 2000 * dt
      y -= vy * dt
      if (y <= 0) {
        y = 0
        el.classList.remove('land')
        void el.offsetWidth
        el.classList.add('land')
        say(vy > 900 ? '喵呜！好痛' : '喵！', 1600)
        flip.style.rotate = '0deg'
        setState('idle', 2500)
      }
    } else if (until && t > until) next()
    el.classList.toggle('left', dir < 0)
    el.style.transform = `translate(${x}px, ${-y}px)`
    requestAnimationFrame(tick)
  }
  setState('idle', 2500)
  requestAnimationFrame(tick)

  // ── 追鼠标：鼠标在窗口底部附近晃时偶尔扑过去 ──
  let chaseCool = 0
  addEventListener('mousemove', (e) => {
    if (reduce || el.hidden || !['idle', 'walk'].includes(state)) return
    if (e.clientY < innerHeight - 160 || now() < chaseCool) return
    if (Math.random() < 0.03) {
      chaseCool = now() + 8000
      goTo(e.clientX - W / 2, true)
    }
  })

  // ── 点击 & 拖拽 ──
  let down = null
  let lastMove = null
  svgEl.addEventListener('pointerdown', (e) => {
    e.preventDefault()
    svgEl.setPointerCapture(e.pointerId)
    const r = el.getBoundingClientRect()
    down = { x: e.clientX, y: e.clientY, ox: e.clientX - r.left, oy: e.clientY - r.top, moved: false }
    lastMove = { x: e.clientX, t: now() }
  })
  svgEl.addEventListener('pointermove', (e) => {
    if (!down) return
    if (!down.moved && Math.hypot(e.clientX - down.x, e.clientY - down.y) < 5) return
    if (!down.moved) {
      down.moved = true
      setState('drag')
      say('放我下来喵！', 1800)
    }
    x = Math.min(innerWidth - W, Math.max(0, e.clientX - down.ox))
    y = Math.max(0, innerHeight - (e.clientY - down.oy) - H)
    const vx = (e.clientX - lastMove.x) / Math.max(1, now() - lastMove.t)
    lastMove = { x: e.clientX, t: now() }
    flip.style.rotate = `${Math.max(-25, Math.min(25, -vx * 12))}deg`
  })
  svgEl.addEventListener('pointerup', () => {
    if (!down) return
    const wasDrag = down.moved
    down = null
    if (wasDrag) {
      vy = 0
      flip.style.rotate = '0deg'
      if (y > 0) setState('fall')
      else setState('idle', 2000)
      return
    }
    // 单击
    if (state === 'sleep') {
      say('唔……谁吵我', 1800)
      return setState('idle', 2500)
    }
    pokes++
    clearTimeout(pokeTimer)
    pokeTimer = setTimeout(() => (pokes = 0), 1500)
    if (pokes >= 5) {
      pokes = 0
      say('别戳啦！', 1500)
      return goTo(x < innerWidth / 2 ? maxX() : 8, true)
    }
    heart()
    say(LINES[Math.floor(Math.random() * LINES.length)])
    setState('idle', 3000)
  })

  addEventListener('resize', () => {
    x = Math.min(x, maxX())
    target = Math.min(target, maxX())
  })

  // ── 显示 / 收起，记住选择 ──
  const KEY = 'meowdown-pet-hidden'
  const sync = () => {
    el.hidden = localStorage.getItem(KEY) === '1'
    document.querySelectorAll('[data-pet-toggle]').forEach((b) => (b.textContent = (el.hidden ? '召唤' : '收起') + NAME))
  }
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-pet-toggle]')) return
    localStorage.setItem(KEY, el.hidden ? '0' : '1')
    sync()
    if (!el.hidden) say('我回来啦～')
  })
  sync()
})()
