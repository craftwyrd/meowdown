<?php
/**
 * WordPress Playground 预览用：创建一篇演示文章（只在本地预览环境运行）
 * HTML 由 assets/js/md-editor.js 的同一套渲染器生成，和在编辑器里保存的结果一致
 */
require_once '/wordpress/wp-load.php';

// 以管理员身份写入，和在编辑器里保存时一样不经过 HTML 过滤
wp_set_current_user( 1 );

if ( get_page_by_path( 'meowdown-demo', OBJECT, 'post' ) ) {
	return;
}

$md = <<<'MD'
## Markdown + 组件写作演示

这是一段 **加粗**、*斜体*、`行内代码`、<kbd>Ctrl</kbd> + <kbd>C</kbd> 和 <mark>高亮</mark>。后台编辑这篇文章就能看到左边写、右边实时预览。

:::tip 写作小提示
所有组件都可以直接用 Markdown 写，工具栏的「提示框」「组件」菜单一点就能插入。
:::

```js title="app.js" {2}
const name = 'Meowdown'
console.log(`hello ${name}`)
```

:::details 点我展开：折叠块
折叠的内容，里面也能写 **Markdown** 和代码块。
:::

:::tabs
@tab Windows
```powershell
winget install Git.Git
```
@tab macOS / Linux
```bash
brew install git
```
:::

:::card https://github.com
GitHub
全球最大的代码托管平台
:::

:::download https://example.com/files/meowdown-1.0.0.zip
Meowdown 主题安装包
信息: v1.0.0 · 1.2 MB
:::

:::hidden reply
评论审核通过后才能看到这段话（作者和管理员始终可见，用无痕窗口能看到锁定状态）。
:::

| 功能 | 状态 |
| --- | --- |
| 登录页 | ✅ |
| 后台配色 | ✅ |

- [x] 写主题
- [ ] 写文章

> [!WARNING]
> GitHub 风格的提示块也照样能用。
MD;

$html = <<<'HTML'
<h2>Markdown + 组件写作演示</h2>
<p>这是一段 <strong>加粗</strong>、<em>斜体</em>、<code>行内代码</code>、<kbd>Ctrl</kbd> + <kbd>C</kbd> 和 <mark>高亮</mark>。后台编辑这篇文章就能看到左边写、右边实时预览。</p>
<div class="callout tip"><i class="md-icon" data-icon="bulb" data-size="16"></i><b>写作小提示</b><div><p>所有组件都可以直接用 Markdown 写，工具栏的「提示框」「组件」菜单一点就能插入。</p>
</div></div>
<pre data-title="app.js" data-line="2"><code class="language-js">const name = 'Meowdown'
console.log(`hello ${name}`)
</code></pre>
<details class="md-collapse"><summary>点我展开：折叠块</summary><div class="md-collapse-body"><p>折叠的内容，里面也能写 <strong>Markdown</strong> 和代码块。</p>
</div></details>
<div class="md-tabs" data-tabs><div class="md-tabs-nav" role="tablist"><button type="button" role="tab" aria-selected="true">Windows</button><button type="button" role="tab" aria-selected="false">macOS / Linux</button></div><div class="md-tab" role="tabpanel"><div class="md-tab-label">Windows</div><pre><code class="language-powershell">winget install Git.Git
</code></pre>
</div><div class="md-tab" role="tabpanel"><div class="md-tab-label">macOS / Linux</div><pre><code class="language-bash">brew install git
</code></pre>
</div></div>
<a class="md-card md-card--link" href="https://github.com" target="_blank" rel="noopener"><span class="md-card-icon"><i class="md-icon" data-icon="link" data-size="20"></i></span><span class="md-card-body"><b>GitHub</b><small>全球最大的代码托管平台</small><span class="md-card-meta">github.com</span></span><span class="md-card-btn">访问</span></a>
<a class="md-card md-card--download" href="https://example.com/files/meowdown-1.0.0.zip" target="_blank" rel="noopener"><span class="md-card-icon"><i class="md-icon" data-icon="download" data-size="20"></i></span><span class="md-card-body"><b>Meowdown 主题安装包</b><span class="md-card-meta">v1.0.0 · 1.2 MB</span></span><span class="md-card-btn">下载</span></a>
<!--md-hidden:reply-->
<p>评论审核通过后才能看到这段话（作者和管理员始终可见，用无痕窗口能看到锁定状态）。</p>
<!--/md-hidden-->
<table>
<thead>
<tr>
<th>功能</th>
<th>状态</th>
</tr>
</thead>
<tbody><tr>
<td>登录页</td>
<td>✅</td>
</tr>
<tr>
<td>后台配色</td>
<td>✅</td>
</tr>
</tbody></table>
<ul>
<li><input checked="" disabled="" type="checkbox"> 写主题</li>
<li><input disabled="" type="checkbox"> 写文章</li>
</ul>
<blockquote>
<p>[!WARNING]
GitHub 风格的提示块也照样能用。</p>
</blockquote>
HTML;

$post_id = wp_insert_post( array(
	'post_title'            => 'Meowdown Markdown 写作演示',
	'post_name'             => 'meowdown-demo',
	'post_status'           => 'publish',
	'post_author'           => 1,
	'post_content'          => wp_slash( $html ),
	'post_content_filtered' => wp_slash( $md ),
) );
update_post_meta( $post_id, '_meowdown_md', 1 );
