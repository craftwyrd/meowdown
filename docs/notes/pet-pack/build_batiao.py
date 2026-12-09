"""从「呆猫八条素材」生成主题用的宠物形象包 pets/batiao/

用法（项目根目录，需要 Pillow）：
    python docs/notes/pet-pack/build_batiao.py

素材来源见 呆猫八条素材/README.md：
- 全身姿势：Bilibili 装扮「呆猫八条」个性主题包里的底栏图标（bilibili-skin/tail_icon_*.png，180x135 同一画布、同一地面线）
- 表情贴纸：同一装扮的表情包（bilibili-emoji/*.png，162x162）
"""
import json
import shutil
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parents[3]
SRC = ROOT / '呆猫八条素材'
OUT = ROOT / 'pets' / 'batiao'

# 姿势：统一裁成同一块区域，保证切换时脚底不跳
POSE_BOX = (28, 12, 156, 135)
POSES = {
    'idle': 'tail_icon_selected_channel',  # 呆坐（招牌呆眼）
    'curious': 'tail_icon_selected_shop',  # 星星眼
    'walk': 'tail_icon_channel',  # 伏低身子，走路/被拎
    'lie': 'tail_icon_main',  # 趴着
    'sleep': 'tail_icon_shop',  # 闭眼睡觉
    'squint': 'tail_icon_myself',  # 眯眼（被摸）
    'wave': 'tail_icon_selected_myself',  # 招手
    'heart': 'tail_icon_pub_btn_bg',  # 抱爱心
    'back': 'tail_icon_selected_main',  # 背过身去
}

FACES = {
    'timid': '不敢吱声', 'defiant': '不服气', 'smirk': '坏笑', 'guilty': '心虚',
    'knife': '想刀喵', 'touched': '感动', 'bonked': '挨打', 'peek': '探头',
    'cute': '撒娇', 'speechless': '无语', 'dizzy': '晕', 'sweat': '流汗',
    'angry': '生气', 'what': '疑问', 'dark': '黑化',
}

R = lambda *items: [dict(zip(('face', 'say', 'pose'), i)) for i in items]

PACK = {
    'name': '呆猫八条',
    'credit': '形象来自 Bilibili 装扮「呆猫八条」，仅限个人非商用',
    'facing': 'right',
    'poses': {
        'idle': ['poses/idle.png', 'poses/idle.png', 'poses/curious.png'],
        'walk': 'poses/walk.png',
        'sleep': 'poses/sleep.png',
        'drag': 'poses/walk.png',
        'lie': 'poses/lie.png',
        'squint': 'poses/squint.png',
        'wave': 'poses/wave.png',
        'heart': 'poses/heart.png',
        'back': 'poses/back.png',
    },
    'faces': {k: f'faces/{k}.png' for k in FACES},
    # 每条：face 气泡里的表情贴纸，say 台词，pose 临时换的姿势（都可省略）
    'events': {
        'click': R(
            ('cute', '摸摸头 ♥', 'squint'),
            ('smirk', '嘿嘿嘿', None),
            ('what', '喵？', 'curious'),
            ('touched', '呜呜，好感动', 'squint'),
            ('peek', '在看什么呢', 'curious'),
            ('guilty', '我什么都没干', None),
            ('defiant', '哼', None),
            (None, '喵～', 'wave'),
        ),
        'drag': R(('sweat', '放我下来喵！'), ('timid', '不敢吱声……'), ('bonked', '轻、轻点')),
        'fall': R(('dizzy', '喵呜！好痛'), ('bonked', '摔晕了……')),
        'land': R(('defiant', '稳稳落地'), (None, '喵！')),
        'wake': R(('speechless', '唔……谁吵我'), ('what', '天亮了？')),
        'angry': R(('angry', '别戳啦！', 'back'), ('knife', '再戳就要刀喵了', 'back'), ('dark', '……', 'back')),
        'catch': R(('smirk', '抓到了！'),),
        'like': R((None, '谢谢你的喜欢！', 'heart'), ('touched', '被点赞了，好感动', 'heart')),
        'greet': R((None, '我回来啦～', 'wave'),),
    },
    # 偶尔自己摆的姿势：key → 持续毫秒范围
    'idlePoses': {'lie': [5000, 10000], 'back': [3000, 5000], 'wave': [1600, 2400]},
}


def main():
    skin, emoji = SRC / 'bilibili-skin', SRC / 'bilibili-emoji'
    if OUT.exists():
        shutil.rmtree(OUT)
    (OUT / 'poses').mkdir(parents=True)
    (OUT / 'faces').mkdir()
    for key, name in POSES.items():
        Image.open(skin / f'{name}.png').convert('RGBA').crop(POSE_BOX).save(OUT / 'poses' / f'{key}.png', optimize=True)
    for key, name in FACES.items():
        im = Image.open(emoji / f'{name}.png').convert('RGBA').resize((96, 96), Image.LANCZOS)
        im.save(OUT / 'faces' / f'{key}.png', optimize=True)
    (OUT / 'pack.json').write_text(json.dumps(PACK, ensure_ascii=False, indent=2), encoding='utf-8')
    print('ok ->', OUT)


if __name__ == '__main__':
    main()
