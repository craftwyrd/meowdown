(async () => {
  const ta = document.querySelector('.md-textarea')
  const before = ta.value
  const set = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value').set
  set.call(ta, before.replace(/&lt;/g, '<').replace(/&gt;/g, '>') + '\n更新后追加：`Map<K, V>` & 符号\n')
  ta.dispatchEvent(new Event('input', { bubbles: true }))
  await new Promise((r) => setTimeout(r, 300))
  document.getElementById('publish').click()
  return JSON.stringify({ before: before.slice(0, 80), md: document.getElementById('meowdown-md-source').dataset.markdown })
})()
