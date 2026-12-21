package com.forestrunner.game.render

import com.forestrunner.game.game.Dino
import com.forestrunner.game.game.ObstacleType
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class PixelArtTest {

    private val obstacleSprites = mapOf(
        ObstacleType.ROCK_SMALL to PixelArt.rockSmall,
        ObstacleType.ROCK_LARGE to PixelArt.rockLarge,
        ObstacleType.MUSHROOMS to PixelArt.mushrooms,
        ObstacleType.LOG to PixelArt.log,
        ObstacleType.STUMP to PixelArt.stump,
        ObstacleType.CACTUS to PixelArt.cactus,
        ObstacleType.BIRD to PixelArt.birdUp,
    )

    private val all = obstacleSprites.values + listOf(
        PixelArt.dinoRun1, PixelArt.dinoRun2, PixelArt.dinoJump, PixelArt.dinoHit,
        PixelArt.dinoDuck1, PixelArt.dinoDuck2, PixelArt.birdDown, PixelArt.cloud,
    )

    @Test
    fun `every sprite is rectangular and uses known colours`() {
        for (sprite in all) {
            sprite.rows.forEach { row ->
                assertEquals(sprite.width, row.length)
                row.forEach { ch -> assertTrue("unknown '$ch'", ch == '.' || ch in PixelArt.PALETTE) }
            }
        }
    }

    @Test
    fun `obstacle sizes match their art`() {
        for ((type, sprite) in obstacleSprites) {
            assertEquals("$type width", type.width, sprite.width.toFloat())
            assertEquals("$type height", type.height, sprite.height.toFloat())
            type.hitboxes.forEach {
                assertTrue(it.left >= 0f && it.right <= type.width && it.top >= 0f && it.bottom <= type.height)
            }
        }
    }

    @Test
    fun `dino sizes match their art`() {
        listOf(PixelArt.dinoRun1, PixelArt.dinoRun2, PixelArt.dinoJump, PixelArt.dinoHit).forEach {
            assertEquals(Dino.STAND_WIDTH, it.width.toFloat())
            assertEquals(Dino.STAND_HEIGHT, it.height.toFloat())
        }
        listOf(PixelArt.dinoDuck1, PixelArt.dinoDuck2).forEach {
            assertEquals(Dino.DUCK_WIDTH, it.width.toFloat())
            assertEquals(Dino.DUCK_HEIGHT, it.height.toFloat())
        }
    }
}
