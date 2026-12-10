(async () => {
  const rows = [...document.querySelectorAll('#the-list tr')].map((tr) => {
    const a = tr.querySelector('a.row-title')
    return a ? `${a.textContent.trim()} | ${a.href} | ${(tr.querySelector('.post-state') || {}).textContent || ''}` : ''
  })
  const r = await fetch('/?rest_route=/wp/v2/posts&_fields=id,title,content&per_page=5&context=view', { credentials: 'same-origin' })
  const posts = await r.json()
  return JSON.stringify({ rows, posts: posts.map((p) => ({ id: p.id, t: p.title.rendered, c: p.content.rendered.slice(0, 600) })) })
})()
