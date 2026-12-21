package com.forestrunner.game.render

import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.BlendMode
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.ColorFilter
import androidx.compose.ui.graphics.FilterQuality
import androidx.compose.ui.graphics.ImageBitmap
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.lerp
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.IntSize
import com.forestrunner.game.game.Environment
import com.forestrunner.game.game.GameConfig
import com.forestrunner.game.game.GameEngine
import com.forestrunner.game.game.GameStatus
import kotlin.math.floor
import kotlin.math.max
import kotlin.math.roundToInt
import kotlin.math.sin
import kotlin.math.sqrt

/**
 * Draws one frame of the game: a layered, scrolling pixel-art forest whose colours
 * follow the score (day, sunset, night), then the obstacles and the dinosaur.
 *
 * The world is scaled by a whole number ([pixelScale]) so every art pixel becomes a
 * crisp square on screen. Background layers scroll at different speeds (parallax).
 */
class GameRenderer(private val sprites: SpriteCache) {

    /** Whole-number scale from world units to screen pixels for a canvas of this size. */
    fun pixelScale(size: Size): Int {
        val portrait = size.height > size.width * 1.2f
        val fit = if (portrait) {
            size.width / GameConfig.PORTRAIT_MIN_WORLD_WIDTH
        } else {
            minOf(size.width / GameConfig.MIN_WORLD_WIDTH, size.height / GameConfig.MIN_WORLD_HEIGHT)
        }
        return max(1, floor(fit).toInt())
    }

    fun draw(scope: DrawScope, engine: GameEngine) = with(scope) {
        val s = pixelScale(size).toFloat()
        val w = size.width / s
        val groundY = engine.groundY
        val sunset = Environment.sunsetAmount(engine.rawScore)
        val night = Environment.nightAmount(engine.rawScore)
        val palette = ScenePalette.forProgress(sunset, night)
        val d = engine.distance
        val t = engine.time

        val ctx = Ctx(this, s)
        drawSky(ctx, palette, groundY)
        drawStars(ctx, w, groundY, night, t)
        drawSunAndMoon(ctx, w, groundY, sunset, night)
        drawClouds(ctx, w, d, t, palette.ambient, 1f - night * 0.75f)
        drawHills(ctx, w, groundY, d, palette.hills)
        drawPines(ctx, w, groundY, d * 0.35f, palette.farTrees, spacing = 24, minH = 26, maxH = 44, seed = 11)
        drawPines(ctx, w, groundY, d * 0.6f, palette.nearTrees, spacing = 58, minH = 48, maxH = 76, seed = 37, trunk = palette.nearTrunks)
        drawBushes(ctx, w, groundY, d * 0.85f, lerp(palette.nearTrees, palette.grass, 0.45f))
        drawGround(ctx, w, groundY, d, palette)
        if (night > 0f) drawFireflies(ctx, w, groundY, t, night)

        val filter = if (palette.ambient == Color.White) null
        else ColorFilter.tint(palette.ambient, BlendMode.Modulate)

        for (o in engine.obstacles) {
            val img = sprites.obstacle(o.type, o.age)
            drawSprite(ctx, img, o.x, o.top(groundY), filter)
        }

        val dino = engine.dino
        val dinoImg = when {
            engine.status == GameStatus.GAME_OVER -> sprites.dinoHit
            !dino.isOnGround -> sprites.dinoJump
            dino.isDucking -> sprites.dinoDuck[((dino.runTime * 10f).toInt()) % 2]
            else -> sprites.dinoRun[((dino.runTime * 10f).toInt()) % 2]
        }
        val dinoTop = groundY - dino.altitude - dinoImg.height
        drawSprite(ctx, dinoImg, GameConfig.DINO_X, dinoTop, filter)
    }

    // ------------------------------------------------------------------ helpers

    /** Bundles the draw scope with the scale and offers "draw a block in world units". */
    private class Ctx(val scope: DrawScope, val s: Float) {
        fun rect(x: Float, y: Float, w: Float, h: Float, color: Color, alpha: Float = 1f) {
            val px = floor(x) * s
            val py = floor(y) * s
            scope.drawRect(color, Offset(px, py), Size(w * s, h * s), alpha = alpha)
        }
    }

    private fun drawSprite(ctx: Ctx, img: ImageBitmap, x: Float, y: Float, filter: ColorFilter?) {
        val s = ctx.s
        ctx.scope.drawImage(
            image = img,
            srcOffset = IntOffset.Zero,
            srcSize = IntSize(img.width, img.height),
            dstOffset = IntOffset((x * s).roundToInt(), (y * s).roundToInt()),
            dstSize = IntSize((img.width * s).toInt(), (img.height * s).toInt()),
            colorFilter = filter,
            filterQuality = FilterQuality.None,
        )
    }

    /** Repeatable pseudo-random value in 0..1 for an integer, so scenery is stable while scrolling. */
    private fun hash(n: Int): Float {
        var x = n * 374761393 + 668265263
        x = (x xor (x ushr 13)) * 1274126177
        x = x xor (x ushr 16)
        return (x and 0xFFFF) / 65535f
    }

    // ------------------------------------------------------------------ layers

    private fun drawSky(ctx: Ctx, p: ScenePalette, groundY: Float) {
        val bands = 12
        val bandH = groundY / bands
        for (i in 0 until bands) {
            val color = lerp(p.skyTop, p.skyBottom, i / (bands - 1f))
            // Draw each band one unit taller so no gaps appear between them.
            ctx.scope.drawRect(color, Offset(0f, i * bandH * ctx.s), Size(ctx.scope.size.width, (bandH + 1f) * ctx.s))
        }
    }

    private fun drawStars(ctx: Ctx, w: Float, groundY: Float, night: Float, t: Float) {
        if (night <= 0f) return
        val count = (w / 6f).toInt()
        for (i in 0 until count) {
            val x = hash(i) * w
            val y = hash(i + 5000) * groundY * 0.65f
            val twinkle = 0.6f + 0.4f * sin(t * (1.5f + hash(i + 900) * 2f) + i)
            val size = if (hash(i + 77) > 0.85f) 2f else 1f
            ctx.rect(x, y, size, size, Color(0xFFFFF7D6), night * twinkle)
        }
    }

    private fun drawSunAndMoon(ctx: Ctx, w: Float, groundY: Float, sunset: Float, night: Float) {
        val sunAlpha = 1f - night
        if (sunAlpha > 0f) {
            val sunX = w * 0.62f
            val sunY = 44f + (groundY - 70f - 44f).coerceAtLeast(0f) * sunset + 40f * night
            val sunColor = lerp(Color(0xFFFFE66B), Color(0xFFFF7A3D), sunset)
            drawDisk(ctx, sunX, sunY, 11, lerp(Color(0xFFFFF4B5), Color(0xFFFFB36B), sunset), sunAlpha * 0.35f)
            drawDisk(ctx, sunX, sunY, 9, sunColor, sunAlpha)
        }
        if (night > 0f) {
            val moonX = w * 0.66f
            val moonY = 48f - 6f * night
            drawDisk(ctx, moonX, moonY, 12, Color(0xFFBFC8FF), night * 0.18f)
            // Crescent: the moon disk minus a second, offset disk.
            val r = 9
            for (dy in -r..r) for (dx in -r..r) {
                val inMoon = dx * dx + dy * dy <= r * r
                val cx = dx - 4; val cy = dy + 2
                val inShadow = cx * cx + cy * cy <= (r - 1) * (r - 1)
                if (inMoon && !inShadow) ctx.rect(moonX + dx, moonY + dy, 1f, 1f, Color(0xFFF4F1D0), night)
            }
        }
    }

    private fun drawDisk(ctx: Ctx, cx: Float, cy: Float, r: Int, color: Color, alpha: Float) {
        for (dy in -r..r) {
            val half = sqrt((r * r - dy * dy).toFloat()).roundToInt()
            ctx.rect(cx - half, cy + dy, half * 2f + 1f, 1f, color, alpha)
        }
    }

    private fun drawClouds(ctx: Ctx, w: Float, distance: Float, t: Float, tint: Color, alpha: Float) {
        val span = w + 80f
        val count = 4
        val filter = if (tint == Color.White) null else ColorFilter.tint(tint, BlendMode.Modulate)
        for (i in 0 until count) {
            val base = i * span / count + hash(i + 300) * 40f
            var x = (base - distance * 0.08f - t * 4f) % span
            if (x < 0f) x += span
            x -= 40f
            val y = 14f + hash(i + 400) * 40f
            val img = sprites.cloud
            ctx.scope.drawImage(
                image = img,
                srcOffset = IntOffset.Zero,
                srcSize = IntSize(img.width, img.height),
                dstOffset = IntOffset((floor(x) * ctx.s).toInt(), (y * ctx.s).toInt()),
                dstSize = IntSize((img.width * ctx.s).toInt(), (img.height * ctx.s).toInt()),
                alpha = alpha,
                colorFilter = filter,
                filterQuality = FilterQuality.None,
            )
        }
    }

    private fun drawHills(ctx: Ctx, w: Float, groundY: Float, distance: Float, color: Color) {
        val col = 4
        val offset = distance * 0.15f
        val first = floor(offset / col).toInt()
        val shift = offset - first * col
        val columns = (w / col).toInt() + 2
        for (i in 0..columns) {
            val k = first + i
            val h = 26f + 14f * sin(k * 0.06f) + 8f * sin(k * 0.17f + 1.3f)
            val hq = floor(h / 2f) * 2f
            ctx.rect(i * col - shift, groundY - hq, col.toFloat(), hq, color)
        }
    }

    /** A row of pixel pine trees standing on the ground line, scrolled by [offset]. */
    private fun drawPines(
        ctx: Ctx, w: Float, groundY: Float, offset: Float, color: Color,
        spacing: Int, minH: Int, maxH: Int, seed: Int, trunk: Color? = null,
    ) {
        val first = floor(offset / spacing).toInt() - 1
        val count = (w / spacing).toInt() + 3
        for (i in 0..count) {
            val k = first + i
            val r = hash(k * 31 + seed)
            val x = k * spacing - offset + r * spacing * 0.5f
            val h = minH + ((maxH - minH) * hash(k * 17 + seed)).toInt()
            drawPine(ctx, x, groundY, h, color, trunk)
        }
    }

    private fun drawPine(ctx: Ctx, x: Float, groundY: Float, height: Int, color: Color, trunk: Color?) {
        val trunkH = (height / 7).coerceAtLeast(3)
        val trunkW = if (height > 40) 4f else 2f
        ctx.rect(x - trunkW / 2f, groundY - trunkH, trunkW, trunkH.toFloat(), trunk ?: color)
        // Foliage: stacked tiers that get narrower towards the top.
        val foliageH = height - trunkH
        val tiers = 3
        val tierH = foliageH / tiers
        val baseHalf = height * 0.32f
        for (tier in 0 until tiers) {
            val tierBottom = groundY - trunkH - tier * tierH * 0.8f
            val tierHalf = baseHalf * (1f - tier * 0.25f)
            for (row in 0 until tierH step 2) {
                val frac = row / tierH.toFloat()
                val half = floor(tierHalf * (1f - frac) + 1f)
                ctx.rect(x - half, tierBottom - row - 2f, half * 2f, 2f, color)
            }
        }
    }

    private fun drawBushes(ctx: Ctx, w: Float, groundY: Float, offset: Float, color: Color) {
        val spacing = 70
        val first = floor(offset / spacing).toInt() - 1
        val count = (w / spacing).toInt() + 3
        for (i in 0..count) {
            val k = first + i
            if (hash(k + 999) < 0.35f) continue
            val x = k * spacing - offset + hash(k + 123) * 30f
            val r = 4 + (hash(k + 55) * 4f).toInt()
            for (dy in -r..0) {
                val half = sqrt((r * r - dy * dy).toFloat()).roundToInt()
                ctx.rect(x - half, groundY + dy - 1f, half * 2f + 1f, 1f, color)
                ctx.rect(x + r - half, groundY + dy - 1f, half * 2f, 1f, color)
            }
        }
    }

    private fun drawGround(ctx: Ctx, w: Float, groundY: Float, distance: Float, p: ScenePalette) {
        val worldH = ctx.scope.size.height / ctx.s
        ctx.rect(0f, groundY, w + 1f, 3f, p.grassTop)
        ctx.rect(0f, groundY + 3f, w + 1f, 4f, p.grass)
        ctx.rect(0f, groundY + 7f, w + 1f, worldH - groundY - 7f + 1f, p.dirt)
        // Darker soil layers further down (visible when the ground is deep, in portrait).
        var layerY = groundY + 40f
        while (layerY < worldH) {
            ctx.rect(0f, layerY, w + 1f, worldH - layerY + 1f, lerp(p.dirt, p.dirtDark, 0.5f), 0.45f)
            layerY += 40f
        }

        // Grass tufts poking up, and pebbles in the dirt, scrolling with the ground.
        val spacing = 9
        val first = floor(distance / spacing).toInt()
        val shift = distance - first * spacing
        val count = (w / spacing).toInt() + 2
        for (i in 0..count) {
            val k = first + i
            val x = i * spacing - shift
            val h1 = hash(k)
            if (h1 > 0.45f) {
                ctx.rect(x, groundY - 1f, 1f, 1f, p.grassTop)
                if (h1 > 0.75f) ctx.rect(x + 2f, groundY - 2f, 1f, 2f, p.grassTop)
            }
            val h2 = hash(k + 7777)
            val depth = worldH - groundY - 12f
            if (h2 > 0.5f) ctx.rect(x + 3f, groundY + 10f + hash(k + 31) * depth, 2f, 1f, p.dirtDark)
            if (h2 > 0.8f) ctx.rect(x + 6f, groundY + 4f, 1f, 1f, p.grassTop)
            if (depth > 40f && h2 > 0.9f) {
                // A buried stone, only where the ground is deep (portrait).
                val sy = groundY + 20f + hash(k + 63) * (depth - 16f)
                ctx.rect(x, sy, 5f, 3f, p.dirtDark)
                ctx.rect(x + 1f, sy - 1f, 3f, 1f, p.dirtDark)
            }
        }
    }

    private fun drawFireflies(ctx: Ctx, w: Float, groundY: Float, t: Float, night: Float) {
        for (i in 0 until 10) {
            val bx = hash(i + 4242) * w
            val by = groundY - 12f - hash(i + 4343) * 40f
            val x = bx + sin(t * 0.7f + i) * 10f
            val y = by + sin(t * 1.3f + i * 2f) * 5f
            val glow = (0.5f + 0.5f * sin(t * 3f + i * 1.7f)) * night
            ctx.rect(x - 1f, y - 1f, 3f, 3f, Color(0xFFE8FF7A), glow * 0.25f)
            ctx.rect(x, y, 1f, 1f, Color(0xFFF4FF9E), glow)
        }
    }
}
