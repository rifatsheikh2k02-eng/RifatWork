# Generates the adaptive launcher icon vector drawables from the dino sprite in PixelArt.kt.
import re, sys
src = open(sys.argv[1]).read(); out = sys.argv[2]
pal = dict(re.findall(r"'(.)' to 0x([0-9A-Fa-f]{8})", src))
body = re.search(r"val dinoRun1 = sprite\(\s*((?:\"[^\"]*\",?\s*)+)\)", src).group(1)
rows = re.findall(r'"([^"]*)"', body)
px = 3.0; ox = (108 - 20*px)/2 + 2; oy = (108 - 20*px)/2
paths = {}
for y, r in enumerate(rows):
    x = 0
    while x < len(r):
        ch = r[x]
        if ch == '.': x += 1; continue
        e = x
        while e < len(r) and r[e] == ch: e += 1
        paths.setdefault(ch, []).append(f"M{ox+x*px:g},{oy+y*px:g}h{(e-x)*px:g}v{px:g}h{-(e-x)*px:g}z")
        x = e
fg = ['<?xml version="1.0" encoding="utf-8"?>',
      '<!-- Generated from PixelArt.dinoRun1 by tools/make_icon.py -->',
      '<vector xmlns:android="http://schemas.android.com/apk/res/android"',
      '    android:width="108dp" android:height="108dp"',
      '    android:viewportWidth="108" android:viewportHeight="108">']
for ch, ps in paths.items():
    fg.append(f'    <path android:fillColor="#{pal[ch][2:]}" android:pathData="{"".join(ps)}" />')
fg.append('</vector>')
open(out + "/ic_launcher_foreground.xml", "w").write("\n".join(fg) + "\n")
bg = '''<?xml version="1.0" encoding="utf-8"?>
<vector xmlns:android="http://schemas.android.com/apk/res/android"
    android:width="108dp" android:height="108dp"
    android:viewportWidth="108" android:viewportHeight="108">
    <path android:fillColor="#5EB8F0" android:pathData="M0,0h108v40h-108z" />
    <path android:fillColor="#8ED1F0" android:pathData="M0,40h108v24h-108z" />
    <path android:fillColor="#66A876" android:pathData="M0,64h12v-10h6v-8h6v8h6v10h20v-14h6v-10h6v10h6v14h18v-12h6v-8h6v8h6v12h0v20h-108z" />
    <path android:fillColor="#7CD155" android:pathData="M0,84h108v4h-108z" />
    <path android:fillColor="#4FA83C" android:pathData="M0,88h108v4h-108z" />
    <path android:fillColor="#8A5A33" android:pathData="M0,92h108v16h-108z" />
</vector>
'''
open(out + "/ic_launcher_background.xml", "w").write(bg)
