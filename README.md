# Meowdown

柔和技术风的 WordPress 个人博客主题：暖灰白底 + 玫瑰粉点缀，支持暗色模式。

![预览](screenshot.png)

**在线预览**：<https://blog.drivod.top/>

- 不依赖任何第三方 CDN；默认头像为昵称首字母，不请求 Gravatar（可在设置里开启并指定镜像）
- 去掉了 WordPress 自带的 emoji CDN 脚本
- 文章封面：特色图片 → 正文第一张图 → 自动生成的标题封面（渐变底色 + 标题 + 标签）
- 文章目录、阅读进度、标题锚点
- 代码块：语言标签、文件名、行号、指定行高亮、复制、长代码折叠、内置轻量语法高亮
- Mermaid 图表（只有文章里出现图表时才加载 `assets/js/vendor/mermaid.min.js`）
- GitHub 风格提示块：`> [!NOTE]` / `[!TIP]` / `[!IMPORTANT]` / `[!WARNING]` / `[!CAUTION]`
- 兼容 WP Githuber MD：修复代码块双重转义、恢复被转义的行内 `<code>`
- 站点跳板：顶栏右侧 + 侧栏「我的站点」，用来链接到自己的其他网站
- 网页宠物：会散步、睡觉、追鼠标，可点击、可拖起来扔，文章被点赞时会回应；支持形象包（多姿势 + 表情贴纸）或上传自定义形象
- 阅读数、点赞、归档页模板、友链页模板、ICP / 公安备案号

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
inc/                   setup / customizer / content / comments / menus / stats / icons / template-tags
template-parts/        卡片、欢迎区、博主卡片、空状态
page-templates/        归档、友链
assets/css/main.css    全部样式（CSS 变量控制明暗主题）
assets/js/main.js      交互：明暗切换、导航、代码块、目录、点赞、图片查看
assets/js/pet.js       网页宠物
pets/                  宠物形象包（自带呆猫八条，格式见 pets/README.md）
assets/js/vendor/      Mermaid（MIT）
docs/                  设计预览等资料
```

## 许可证

主题代码以 [GPL-2.0-or-later](LICENSE) 发布。第三方组件：

- `assets/js/vendor/mermaid.min.js`：Mermaid，MIT 协议，见同目录 `MERMAID-LICENSE.txt`
- `pets/batiao/`：「呆猫八条」形象来自 Bilibili 装扮「呆猫八条」的个性主题与表情包，版权归原作者所有，不适用本主题的 GPL 协议，仅供个人非商用博客使用
- `docs/previews/cute-redesign/fonts/zcool-kuaile`：站酷快乐体，SIL OFL 1.1 协议（仅设计预览使用，主题本身不加载）
