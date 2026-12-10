(async () => {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  const out = {}
  const src = () => document.getElementById('meowdown-md-source').value
  const ta = document.querySelector('.md-textarea')
  ta.focus()
  document.execCommand('insertText', false, '## 表格测试\n\n前面一段。\n')
  await sleep(200)
  // 工具栏插入表格
  const tableBtn = [...document.querySelectorAll('.md-tool')].find((b) => b.textContent === '表格')
  tableBtn.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }))
  tableBtn.click()
  await sleep(600)
  out.widget = !!document.querySelector('.md-tbl')
  out.focusIsHeader = document.activeElement && document.activeElement.dataset.r === '0'
  // 依次填格子：用 Tab 前进
  const type = async (text) => {
    document.execCommand('insertText', false, text)
    await sleep(60)
  }
  const key = async (k, opt = {}) => {
    document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...opt }))
    await sleep(120)
  }
  await type('名称'); await key('Tab'); await type('版本'); await key('Tab'); await type('说明 | 竖线')
  await key('Tab'); await type('Meowdown'); await key('Tab'); await type('1.0'); await key('Tab'); await type('主题')
  // 最后一格 Tab 自动加行
  await key('Tab'); await key('Tab'); await key('Tab'); await key('Tab')
  out.rows = document.querySelectorAll('.md-tbl tbody tr').length
  // 居中第二列
  document.querySelector('.md-cell[data-r="0"][data-c="1"]').focus()
  await sleep(100)
  ;[...document.querySelectorAll('.md-tbl-btn')].find((b) => b.textContent === '居中').click()
  await sleep(200)
  out.source1 = src()
  // 切源码再切回
  ;[...document.querySelectorAll('.md-tbl-btn')].find((b) => b.textContent === '源码').click()
  await sleep(300)
  out.srcView = !!document.querySelector('.md-tbl-src textarea')
  ;[...document.querySelectorAll('.md-tbl-btn')].find((b) => b.textContent === '表格视图').click()
  await sleep(300)
  out.backToGrid = !!document.querySelector('.md-tbl')
  // 从最后一行按下方向键离开表格，继续写
  const lastRow = document.querySelectorAll('.md-tbl tbody tr').length
  document.querySelector(`.md-cell[data-r="${lastRow}"][data-c="0"]`).focus()
  await key('ArrowDown')
  out.leftTable = document.activeElement.classList.contains('md-textarea')
  await type('\n表格后面的文字。')
  await sleep(300)
  out.final = src()
  out.previewTable = !!document.querySelector('.md-preview table th')
  out.contentHasTable = /<table>/.test(document.getElementById('content').value)
  return JSON.stringify(out)
})()
