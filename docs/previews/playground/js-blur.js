(async () => {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  const ta = document.querySelector('.md-textarea')
  ta.focus()
  document.execCommand('insertText', false, '前面\n\n| 名称 | 版本 |\n| --- | --- |\n| a | b |\n\n结尾。\n')
  await sleep(300)
  let blurFired = false
  ta.addEventListener('blur', () => (blurFired = true))
  ta.blur()
  await sleep(800)
  const a = { blurFired, active: document.activeElement.tagName, tables: document.querySelectorAll('.md-tbl').length }
  // 换一种离开方式：点标题框
  ta.focus()
  await sleep(100)
  document.getElementById('title').focus()
  await sleep(800)
  a.tables2 = document.querySelectorAll('.md-tbl').length
  return JSON.stringify(a)
})()
