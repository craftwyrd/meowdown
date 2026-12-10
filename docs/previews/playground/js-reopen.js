(async () => {
  await new Promise((r) => setTimeout(r, 4000))
  const ta = document.querySelector('.md-textarea')
  return JSON.stringify({ url: location.href, ready: document.readyState, len: document.documentElement.outerHTML.length, text: document.body ? document.body.innerText.slice(0, 300) : '', md: ta ? ta.value.slice(0, 200) : null, name: (document.getElementById('meowdown-md-source') || { getAttribute: () => 'none' }).getAttribute('name') })
})()
