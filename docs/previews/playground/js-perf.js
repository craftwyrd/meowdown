(async () => { try {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  const frame = () => new Promise((r) => setTimeout(() => { document.body.offsetHeight; r() }, 0))
  const ta = document.querySelector('.md-textarea')
  ta.focus()
  let doc = '## 性能测试\n\n'
  for (let i = 1; i <= 80; i++) doc += `第 ${i} 段：中文和 English mixed 的长段落，**加粗** 和 \`代码\`，一二三四五六七八九十。\n\n` + (i % 10 === 0 ? '```js\nconst a = 1\nfunction f(x) { return x * 2 }\n```\n\n' : '')
  doc += '| 名称 | 版本 | 说明 |\n| --- | --- | --- |\n| a | b | c |\n| d | e | f |\n\n结尾。\n'
  document.execCommand('insertText', false, doc)
  ta.blur()
  await sleep(800)
  const cell = document.querySelector('.md-cell[data-r="1"][data-c="2"]')
  const measure = async (target, n) => {
    target.focus()
    const times = []
    for (let i = 0; i < n; i++) {
      const t0 = performance.now()
      document.execCommand('insertText', false, '字')
      await frame()
      times.push(performance.now() - t0)
    }
    times.sort((a, b) => a - b)
    return { median: +times[n >> 1].toFixed(1), max: +times[n - 1].toFixed(1) }
  }
  const out = { tableFound: !!cell }
  out.title = await measure(document.getElementById('title'), 30)
  // 同步部分（React 处理一次输入）单独计时
  cell.focus()
  let syncT = []
  for (let i = 0; i < 20; i++) { const t0 = performance.now(); document.execCommand('insertText', false, '字'); syncT.push(performance.now() - t0); await frame() }
  syncT.sort((a, b) => a - b)
  out.cellSync = +syncT[10].toFixed(1)
  out.cell = await measure(cell, 40)
  const tas = document.querySelectorAll('.md-textarea')
  const last = tas[tas.length - 1]
  last.setSelectionRange(0, 0)
  out.text = await measure(last, 40)
  await sleep(500)
  out.previewHasCell = document.querySelector('.md-preview table').textContent.includes('字字字')
  const srcBox = document.querySelector('.md-src'), pane = document.querySelector('.md-pane')
  pane.scrollTop = (pane.scrollHeight - pane.clientHeight) / 2
  await sleep(300)
  out.scrollFromPreview = +(srcBox.scrollTop / (srcBox.scrollHeight - srcBox.clientHeight)).toFixed(2)
  await sleep(200)
  srcBox.scrollTop = 0
  await sleep(300)
  out.scrollFromSrc = pane.scrollTop
  // 立即提交前补写：模拟 submit
  document.execCommand('insertText', false, 'END')
  document.getElementById('post').dispatchEvent(new Event('submit', { cancelable: true }))
  out.flushed = document.getElementById('content').value.includes('END')
  return JSON.stringify(out)
} catch (e) { return 'ERR ' + e.stack } })()
