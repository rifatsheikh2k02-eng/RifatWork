# Renders the sprite grids found in PixelArt.kt to a PNG for visual review.
import re, sys
from PIL import Image
src = open(sys.argv[1]).read()
pal = dict(re.findall(r"'(.)' to 0x([0-9A-Fa-f]{8})", src))
sprites = re.findall(r"val (\w+) = sprite\(\s*((?:\"[^\"]*\",?\s*)+)\)", src)
scale = 8; pad = 4
imgs = []
for name, body in sprites:
    rows = re.findall(r'"([^"]*)"', body)
    w = max(len(r) for r in rows)
    bad = [i for i,r in enumerate(rows) if len(r)!=w]
    if bad: print("ragged", name, bad)
    im = Image.new("RGBA", (w, len(rows)), (210,230,240,255))
    for y,r in enumerate(rows):
        for x,ch in enumerate(r):
            if ch=='.': continue
            if ch not in pal: print("unknown", name, ch); continue
            v=int(pal[ch],16); im.putpixel((x,y),((v>>16)&255,(v>>8)&255,v&255,255))
    imgs.append(im.resize((w*scale,len(rows)*scale),Image.NEAREST))
W=sum(i.width for i in imgs)+pad*scale*(len(imgs)+1); H=max(i.height for i in imgs)+2*pad*scale
out=Image.new("RGBA",(W,H),(255,255,255,255)); x=pad*scale
for i in imgs: out.paste(i,(x,pad*scale)); x+=i.width+pad*scale
out.save(sys.argv[2]); print("sprites:", [s[0] for s in sprites])
