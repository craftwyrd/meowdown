(async () => {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
  const ta = document.querySelector('.md-textarea')
  const out = {
    root: !!document.querySelector('#meowdown-md-root .md-editor'),
    gutenberg: !!document.querySelector('.block-editor'),
    postdivHidden: getComputedStyle(document.getElementById('postdivrich')).display,
    tinymce: !!window.tinymce && !!tinymce.get('content'),
  }
  if (ta) {
    const set = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value').set
    set.call(ta, '## 你好\n\n:::tip 小提示\n内容 **加粗**\n:::\n\n```js\nconst a = 1\n```\n')
    ta.dispatchEvent(new Event('input', { bubbles: true }))
    await sleep(300)
    out.contentHtml = document.getElementById('content').value.slice(0, 120)
    out.sourceName = document.getElementById('meowdown-md-source').getAttribute('name')
    out.previewCallout = !!document.querySelector('.md-preview .callout.tip svg')
    out.previewCode = !!document.querySelector('.md-preview .codebox')
  }
  return JSON.stringify(out)
})()
