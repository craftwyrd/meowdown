(async () => {
  const srcs = [...document.scripts].map((s) => s.src).filter((s) => /react|element/.test(s))
  return JSON.stringify({ srcs, memo: typeof wp.element.memo, scriptDebug: srcs.some((s) => /react\.js/.test(s) && !/min/.test(s)) })
})()
