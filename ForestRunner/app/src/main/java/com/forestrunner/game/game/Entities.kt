package com.forestrunner.game.game

/** Axis-aligned rectangle in world units. y grows downwards, like screen coordinates. */
data class Box(val left: Float, val top: Float, val right: Float, val bottom: Float) {
    fun intersects(o: Box): Boolean =
        left < o.right && o.left < right && top < o.bottom && o.top < bottom
}

/** A hitbox relative to a sprite's top-left corner. */
data class LocalBox(val left: Float, val top: Float, val right: Float, val bottom: Float) {
    fun at(x: Float, y: Float) = Box(x + left, y + top, x + right, y + bottom)
}

/**
 * The obstacle kinds. Sizes match the sprites in [com.forestrunner.game.render.PixelArt];
 * hitboxes are a little smaller than the art so near misses feel fair.
 */
enum class ObstacleType(
    val width: Float,
    val height: Float,
    val hitboxes: List<LocalBox>,
    val flying: Boolean = false,
    val tall: Boolean = false,
) {
    ROCK_SMALL(14f, 10f, listOf(LocalBox(2f, 2f, 12f, 10f))),
    ROCK_LARGE(24f, 14f, listOf(LocalBox(2f, 2f, 14f, 14f), LocalBox(14f, 4f, 22f, 14f))),
    MUSHROOMS(16f, 12f, listOf(LocalBox(1f, 1f, 14f, 12f))),
    LOG(28f, 12f, listOf(LocalBox(2f, 2f, 26f, 11f))),
    STUMP(16f, 18f, listOf(LocalBox(2f, 1f, 14f, 18f)), tall = true),
    CACTUS(12f, 22f, listOf(LocalBox(3f, 1f, 9f, 22f), LocalBox(0f, 5f, 12f, 12f)), tall = true),
    BIRD(19f, 12f, listOf(LocalBox(2f, 5f, 17f, 10f), LocalBox(12f, 4f, 18f, 8f)), flying = true);
}

/** Heights (bottom of the bird above the ground) that birds fly at. */
enum class BirdHeight(val altitude: Float) {
    /** Skims the ground: jump over it. */
    LOW(3f),
    /** Head height: duck under it or jump high. */
    MID(14f),
    /** Overhead: just keep running (jumping into it is a mistake). */
    HIGH(34f),
}

class Obstacle(
    val type: ObstacleType,
    /** Left edge in world units. */
    var x: Float,
    /** Distance from the ground to the bottom of the obstacle. Zero for ground obstacles. */
    val altitude: Float = 0f,
) {
    /** Running time, used for the bird's wing animation. */
    var age: Float = 0f
    val right: Float get() = x + type.width

    fun top(groundY: Float) = groundY - altitude - type.height

    fun hitboxes(groundY: Float): List<Box> {
        val top = top(groundY)
        return type.hitboxes.map { it.at(x, top) }
    }
}

class Dino {
    /** Height of the dino's feet above the ground. */
    var altitude = 0f
    /** Vertical speed, positive is upwards. */
    var velocity = 0f
    var isDucking = false
    var fastFalling = false
    /** Time since the last jump started; used to cancel a jump that began a swipe. */
    var timeSinceJump = Float.MAX_VALUE
    /** Drives the running-legs animation. */
    var runTime = 0f

    val isOnGround: Boolean get() = altitude <= 0f

    val width: Float get() = if (isDucking && isOnGround) DUCK_WIDTH else STAND_WIDTH
    val height: Float get() = if (isDucking && isOnGround) DUCK_HEIGHT else STAND_HEIGHT

    fun hitboxes(x: Float, groundY: Float): List<Box> {
        val top = groundY - altitude - height
        val boxes = if (isDucking && isOnGround) DUCK_BOXES else STAND_BOXES
        return boxes.map { it.at(x, top) }
    }

    fun reset() {
        altitude = 0f; velocity = 0f; isDucking = false; fastFalling = false
        timeSinceJump = Float.MAX_VALUE; runTime = 0f
    }

    companion object {
        const val STAND_WIDTH = 20f
        const val STAND_HEIGHT = 20f
        const val DUCK_WIDTH = 26f
        const val DUCK_HEIGHT = 12f

        /** Head and body boxes for the standing / jumping pose (20 x 20 sprite). */
        val STAND_BOXES = listOf(
            LocalBox(11f, 1f, 19f, 7f),
            LocalBox(3f, 8f, 16f, 19f),
        )

        /** One long box for the ducking pose (26 x 12 sprite). */
        val DUCK_BOXES = listOf(
            LocalBox(1f, 2f, 25f, 11f),
        )
    }
}
