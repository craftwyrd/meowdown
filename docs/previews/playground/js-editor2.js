(async () => {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  const ta = document.querySelector('.md-textarea')
  const set = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value').set
  let src = '## 编辑区着色测试\n\n这是 **加粗**、`行内代码`、[链接](https://example.com) 和 <kbd>Ctrl</kbd>。\n\n\n\n上面有三个空行。\n\n- 列表一\n- [ ] 任务\n\n> 引用一段话\n\n```js title="a.js"\n// 注释\nconst name = "Meowdown" // 很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长很长的一行\nfunction hi(n) { return n * 2 }\n```\n\n:::tip 小提示\n内容\n:::\n\n'
  for (let i = 1; i <= 60; i++) src += `第 ${i} 段：中文和 English mixed 的长段落，用来测试自动换行后着色层和文本框是否还对得齐，一二三四五六七八九十。\n\n`
  set.call(ta, src)
  ta.dispatchEvent(new Event('input', { bubbles: true }))
  await sleep(500)
  const hl = document.querySelector('.md-hl')
  const out = { taH: ta.scrollHeight, hlH: hl.scrollHeight }
  // 滚到中间，把光标放到第 30 段末尾，插入提示框
  const pos = ta.value.indexOf('第 30 段')
  ta.focus()
  ta.setSelectionRange(pos, pos)
  ta.scrollTop = 1500
  await sleep(100)
  out.before = ta.scrollTop
  document.querySelector('.md-menu-wrap .md-tool').click()
  await sleep(200)
  document.querySelector('.md-menu-item.is-tip').click()
  await sleep(400)
  out.after = ta.scrollTop
  out.inserted = ta.value.slice(pos, pos + 20)
  out.hlScroll = hl.scrollTop
  out.alignedAfter = ta.scrollHeight === hl.scrollHeight
  document.execCommand('undo')
  await sleep(300)
  out.undone = ta.value === src
  ta.scrollTop = 0
  hl.scrollTop = 0
  return JSON.stringify(out)
})()
