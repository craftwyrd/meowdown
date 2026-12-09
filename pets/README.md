# 宠物形象包

把网页宠物换成别的角色：在这个目录下建一个文件夹（名字用小写字母、数字、`-`），放进图片和一个 `pack.json`，然后在「外观 → 自定义 → Meowdown 主题设置 → 网页宠物 → 形象包」里选中它。

形象包也可以放在 `wp-content/uploads/meowdown-pets/<名字>/`，这样更新主题时不会被覆盖；同名时 uploads 里的优先。

> 主题自带的 `batiao/`（呆猫八条）形象来自 Bilibili 装扮，版权归原作者，仅供个人非商用。用别人的角色做形象包，请自己确认授权。

## pack.json

```json
{
  "name": "呆猫八条",
  "facing": "right",
  "poses": {
    "idle": ["poses/idle.png", "poses/curious.png"],
    "walk": "poses/walk.png",
    "sleep": "poses/sleep.png",
    "drag": "poses/walk.png",
    "heart": "poses/heart.png",
    "back": "poses/back.png"
  },
  "faces": {
    "sweat": "faces/sweat.png",
    "dizzy": "faces/dizzy.png"
  },
  "events": {
    "click": [{ "face": "sweat", "say": "喵？", "pose": "heart" }],
    "drag": [{ "face": "sweat", "say": "放我下来喵！" }],
    "fall": [{ "face": "dizzy", "say": "好痛" }]
  },
  "idlePoses": { "back": [3000, 5000] }
}
```

| 字段 | 说明 |
| --- | --- |
| `name` | 在设置里显示的名字 |
| `facing` | 图里角色朝哪边，`right`（默认）或 `left`；往反方向走时会镜像 |
| `poses` | 姿势图，值可以是一张图或几张图（随机挑一张）。`idle` 必填；`walk` / `sleep` / `drag` 缺了用 `idle`。其他名字随便起，给 `events` 和 `idlePoses` 用 |
| `faces` | 表情贴纸，显示在对话气泡左边（40×40，方形最好） |
| `events` | 各种时刻的反应，每个事件是一组候选，随机挑一条；每条的 `face`、`say`、`pose` 都可以省略 |
| `idlePoses` | 闲着时偶尔摆的姿势：`姿势名: [最短毫秒, 最长毫秒]` |

图片路径相对于形象包目录，也可以写完整网址。所有姿势图最好是**同样大小的画布、脚底在同一高度**，切换时才不会跳。宠物宽度由设置里的「宽度」决定，高度按图的比例。

### 事件

| 事件 | 什么时候 | 默认台词 |
| --- | --- | --- |
| `click` | 单击（和设置里的「点击时的台词」各占一半） | — |
| `drag` | 被拎起来 | 放我下来喵！ |
| `fall` | 从高处摔下来 | 喵呜！好痛 |
| `land` | 从低处落下 | 喵！ |
| `wake` | 睡着时被点醒 | 唔……谁吵我 |
| `angry` | 连戳 5 下；这一条带 `pose` 时原地生气，否则跑开 | 别戳啦！ |
| `catch` | 扑到鼠标 | 抓到了！ |
| `like` | 访客给文章点赞 | 谢谢你的喜欢！ |
| `greet` | 从页脚召唤回来 | 我回来啦～ |
