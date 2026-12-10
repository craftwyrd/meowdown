(async () => {
  await new Promise((r) => setTimeout(r, 1500))
  const srcEl = document.getElementById('meowdown-md-source')
  return JSON.stringify({ tables: document.querySelectorAll('.md-tbl').length, cells: document.querySelectorAll('.md-tbl .md-cell').length, untouched: !document.getElementById('content').value.includes('md-blank') && srcEl.value === srcEl.defaultValue, blocks: document.querySelectorAll('.md-seg').length })
})()
