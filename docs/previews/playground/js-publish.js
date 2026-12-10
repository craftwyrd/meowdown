(async () => {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  document.getElementById('title').value = '保存测试'
  const ta = document.querySelector('.md-textarea')
  const set = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value').set
  set.call(ta, '## 保存测试\n\n:::warning 注意\n`List<String>` 和 a < b 原样保留\n:::\n\n:::hidden login\n登录才可见的秘密 SECRET-42\n:::\n\n第一段\n第二行\n')
  ta.dispatchEvent(new Event('input', { bubbles: true }))
  await sleep(300)
  document.getElementById('publish').click()
  return 'clicked'
})()
