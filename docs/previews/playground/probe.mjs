// 本地预览检查：请求一个地址，打印状态码、耗时和开头内容。用法：node probe.mjs <网址>
const t = Date.now()
try {
  const r = await fetch(process.argv[2], { redirect: 'manual', signal: AbortSignal.timeout(60000) })
  const b = await r.text()
  console.log(r.status, Date.now() - t + 'ms', r.headers.get('location') || '', b.length)
  console.log(b.replace(/\s+/g, ' ').slice(0, 600))
} catch (e) {
  console.log('ERR', Date.now() - t, e.message)
}
