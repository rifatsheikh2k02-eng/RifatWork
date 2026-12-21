package com.forestrunner.game.render

import android.graphics.Bitmap
import androidx.compose.ui.graphics.ImageBitmap
import androidx.compose.ui.graphics.asImageBitmap
import com.forestrunner.game.game.ObstacleType

/** Converts the [PixelArt] grids into bitmaps once, so drawing a frame is just blitting. */
class SpriteCache {
    val dinoRun = listOf(PixelArt.dinoRun1.toBitmap(), PixelArt.dinoRun2.toBitmap())
    val dinoDuck = listOf(PixelArt.dinoDuck1.toBitmap(), PixelArt.dinoDuck2.toBitmap())
    val dinoJump = PixelArt.dinoJump.toBitmap()
    val dinoHit = PixelArt.dinoHit.toBitmap()
    val bird = listOf(PixelArt.birdUp.toBitmap(), PixelArt.birdDown.toBitmap())
    val cloud = PixelArt.cloud.toBitmap()

    private val obstacles: Map<ObstacleType, ImageBitmap> = mapOf(
        ObstacleType.ROCK_SMALL to PixelArt.rockSmall.toBitmap(),
        ObstacleType.ROCK_LARGE to PixelArt.rockLarge.toBitmap(),
        ObstacleType.MUSHROOMS to PixelArt.mushrooms.toBitmap(),
        ObstacleType.LOG to PixelArt.log.toBitmap(),
        ObstacleType.STUMP to PixelArt.stump.toBitmap(),
        ObstacleType.CACTUS to PixelArt.cactus.toBitmap(),
    )

    fun obstacle(type: ObstacleType, age: Float): ImageBitmap =
        if (type == ObstacleType.BIRD) bird[((age * 6f).toInt()) % 2] else obstacles.getValue(type)
}

fun PixelSprite.toBitmap(): ImageBitmap {
    val pixels = IntArray(width * height)
    rows.forEachIndexed { y, row ->
        row.forEachIndexed { x, ch ->
            if (ch != '.') {
                val argb = PixelArt.PALETTE[ch] ?: error("Unknown pixel colour '$ch'")
                pixels[y * width + x] = argb.toInt()
            }
        }
    }
    return Bitmap.createBitmap(pixels, width, height, Bitmap.Config.ARGB_8888).asImageBitmap()
}
