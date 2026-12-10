# Meowdown

二次元风格的 WordPress 个人博客主题（参照 lolimeow）：首页大图横幅 + 波浪、描边胶囊与硬投影、彩虹渐变字，支持暗色模式。

![预览](screenshot.png)

**在线预览**：<https://blog.drivod.top/>

- 不依赖任何第三方 CDN；默认头像为昵称首字母，不请求 Gravatar（可在设置里开启并指定镜像）
- 去掉了 WordPress 自带的 emoji CDN 脚本
- 首页大图横幅：自定义里上传图片，可调缩放和对齐位置（图片带黑边、水印时放大后挪出画面）
- 前台默认不显示 WordPress 管理工具栏，登录后用顶栏右侧的头像菜单（写文章、编辑本页、评论、后台）
- 文章封面：特色图片 → 正文第一张图 → 自动生成的标题封面（渐变底色 + 标题 + 标签）
- 文章目录、阅读进度、标题锚点
- 代码块：语言标签、文件名、行号、指定行高亮、复制、长代码折叠、内置轻量语法高亮
- Mermaid 图表（只有文章里出现图表时才加载 `assets/js/vendor/mermaid.min.js`）
- GitHub 风格提示块：`> [!NOTE]` / `[!TIP]` / `[!IMPORTANT]` / `[!WARNING]` / `[!CAUTION]`
- 兼容 WP Githuber MD：修复代码块双重转义、恢复被转义的行内 `<code>`
- 站点跳板：顶栏右侧 + 侧栏「我的站点」，用来链接到自己的其他网站
- 网页宠物：会散步、睡觉、追鼠标，可点击、可拖起来扔，文章被点赞时会回应；支持形象包（多姿势 + 表情贴纸）或上传自定义形象
- 阅读数、点赞、归档页模板、友链页模板、ICP / 公安备案号
- 写作：整页 Markdown 编辑器（取代区块编辑器，分屏实时预览 + 格式工具栏 + 全屏），组件有提示框、折叠块、链接 / 下载卡片、标签页、隐藏内容（登录 / 评论后可见）
- 后台：主题风格的登录页、Meowdown 后台配色、仪表盘「博客概览」、文章列表阅读 / 点赞列

## 本地预览

不需要装 PHP 和数据库，用 WordPress Playground 在本机临时跑一个站点（数据在内存里，停掉即清空）：

```bash
npx @wp-playground/cli@latest server --port=9400 --mount-dir <主题目录> /wordpress/wp-content/themes/meowdown --blueprint=docs/previews/playground/blueprint.json --login
```

打开 <http://127.0.0.1:9400/wp-admin/>，会自动启用主题并生成一篇演示文章。`--login` 会让所有请求都以管理员身份访问，要看访客效果时去掉它另开一个端口。网络需要代理时，给这条命令设置 `HTTPS_PROXY` 和 `NODE_USE_ENV_PROXY=1`。

## 安装

把整个目录放到 `wp-content/themes/meowdown`（目录名随意），在后台「外观 → 主题」启用。`docs/` 是开发资料，部署时可以不带。

## 配置

所有设置都在「外观 → 自定义 → Meowdown 主题设置」。

### 菜单（外观 → 菜单）

| 位置 | 用途 |
|---|---|
| 顶栏导航 | 首页、归档、友链、关于等 |
| 站点跳板 | 外部站点。前 N 项（默认 1）直接显示在顶栏，其余收进「站点」下拉；侧栏「我的站点」显示全部 |
| 页脚链接 | 页脚右侧的链接 |

站点跳板的菜单项：

- **CSS 类**填 `icon-video` / `icon-tool` / `icon-pulse` / `icon-book` / `icon-image` / `icon-code` / `icon-music` 选择图标（需要先在菜单页右上角「显示选项」里勾选「CSS 类」和「描述」）
- **描述**显示为副标题，不填则显示域名
- 外站链接默认在新窗口打开

### 页面模板

- **归档**：新建页面，模板选「归档」，按年份列出全部文章
- **友链**：新建页面，模板选「友链」；友链在后台「链接」里管理，页面正文显示在友链下方

### 写文章：Markdown + 组件

文章和页面不用区块编辑器，编辑页的正文区是主题自带的 **整页 Markdown 编辑器**：默认左右分屏，左边写、右边实时预览（滚动同步），效果和前台一致；也可以切到只写 / 只看，或者全屏写作（Esc 退出）。工具栏可以插入常用格式、媒体库图片、代码块、表格、Mermaid 图表，「提示框」「组件」两个菜单一键插入下面这些组件。右上角 `?` 是语法速查。

左侧是源码编辑，标题、列表、代码块、`:::` 组件行会着色；表格直接显示成表格，格子里直接写，Tab 跳到下一格、Enter 到下一行，表格上方的工具条可以加删行列、设置对齐，点「源码」切回竖线写法。连续多个空行会在预览和前台保留成空白。

Markdown 原文存在 `post_content_filtered`，渲染好的 HTML 存在 `post_content`（和 WP Githuber MD、Jetpack 的存法一致），前台直接输出 HTML。以前不是用 Markdown 写的文章，打开后会把原来的 HTML 当原文显示，不改动就保存不会动它。

````md
:::tip 可选标题          ← note / tip / important / warning / caution，也支持 > [!TIP]
内容
:::

:::details 点击展开      ← 写成 :::details open 标题 默认展开
内容
:::

:::tabs
@tab Windows
内容
@tab macOS
内容
:::

:::card https://github.com
GitHub
一句话介绍
:::

:::download https://example.com/a.zip   ← 下载卡片，工具栏里可以直接从媒体库选文件
文件名
信息: v1.0 · 3 MB
按钮: 立即下载
:::

:::hidden reply          ← reply 评论后可见 / login 登录后可见
内容
:::

```js title="app.js" {2,4-5}   ← 代码块：语言、文件名、高亮行
```
````

快捷键：Ctrl+B / I / K，Tab 缩进，列表里回车自动续写。

隐藏内容只在输出时按访客身份决定显示还是换成提示，不会出现在 RSS 里；用了整页缓存插件时，需要对已登录用户和评论过的访客关闭缓存。

> [!NOTE]
> 换用本主题后请停用 WP Githuber MD（以及 Classic Editor 之类改编辑器的插件），否则两个编辑器会抢同一个正文框。想让其他文章类型也用这个编辑器，可以用 `meowdown_markdown_post_types` 过滤器添加。

### 后台与登录

「Meowdown 主题设置 → 后台与登录」里可以开关登录页样式、换登录页背景图、设置后台是否默认使用 Meowdown 配色（每个人也可以在「个人资料 → 管理界面配色方案」里自己选）。

### 代码块写法

Markdown 里的 ```` ```js ```` 会生成 `language-js` 类名，主题据此显示语言并高亮。在 HTML 里还可以加：

```html
<pre data-title="docker-compose.yaml" data-line="2,4-5"><code class="language-yaml">...</code></pre>
```

### 网页宠物

在「网页宠物」里可以改名字、台词、大小，或者上传自己的形象图（朝右绘制，PNG / GIF / WebP / SVG 都可以）。四个状态（站立、走路、睡觉、被拎起来）可以分别上传，也可以只传一张。访客可以点页脚的「收起」把它藏起来。

想要更完整的角色，可以做一个**形象包**：一个文件夹里放几张姿势图、几张表情贴纸和一个 `pack.json`，宠物就会按状态换姿势，被拎起、摔下、被戳、被点赞时在气泡里配上对应的表情和台词。形象包放在 `pets/<名字>/` 或 `wp-content/uploads/meowdown-pets/<名字>/`，在「网页宠物 → 形象包」里选择。格式见 [pets/README.md](pets/README.md)。

主题自带一个形象包 `pets/batiao/`（呆猫八条），默认启用。

## 目录结构

```
functions.php          入口
inc/                   setup / customizer / content / markdown / comments / menus / stats / icons / template-tags
inc/admin/             登录页、后台配色与仪表盘
template-parts/        文章卡片、博主卡片、空状态
page-templates/        归档、友链
assets/css/main.css    前台样式（CSS 变量控制明暗主题）
assets/css/prose.css   正文排版；content.css 正文组件（提示块、代码块外框、卡片等），前台和编辑器预览共用
assets/css/md-editor.css 后台 Markdown 编辑器界面
assets/css/editor.css  区块编辑器正文样式（文章、页面之外仍用区块编辑器的地方）
assets/css/login.css   登录页；admin-colors.css 后台配色；admin.css 仪表盘小组件
assets/js/main.js      交互：明暗切换、导航、代码块、标签页、目录、点赞、图片查看
assets/js/highlight.js 轻量语法高亮（前台与编辑器预览共用）
assets/js/md-editor.js 整页 Markdown 编辑器（无需构建）
assets/js/pet.js       网页宠物
pets/                  宠物形象包（自带呆猫八条，格式见 pets/README.md）
assets/js/vendor/      Mermaid、marked（均为 MIT）
docs/                  设计预览等资料
```

## 许可证

主题代码以 [GPL-2.0-or-later](LICENSE) 发布。第三方组件：

- `assets/js/vendor/mermaid.min.js`：Mermaid，MIT 协议，见同目录 `MERMAID-LICENSE.txt`
- `assets/js/vendor/marked.min.js`：marked 15.0.12，MIT 协议，见同目录 `MARKED-LICENSE.md`（只在编辑器里加载）
- `pets/batiao/`：「呆猫八条」形象来自 Bilibili 装扮「呆猫八条」的个性主题与表情包，版权归原作者所有，不适用本主题的 GPL 协议，仅供个人非商用博客使用
- `docs/previews/cute-redesign/fonts/zcool-kuaile`：站酷快乐体，SIL OFL 1.1 协议（仅设计预览使用，主题本身不加载）
