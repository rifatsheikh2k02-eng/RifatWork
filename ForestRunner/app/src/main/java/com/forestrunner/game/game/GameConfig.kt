package com.forestrunner.game.game

/**
 * All gameplay tuning numbers live here so difficulty can be balanced in one place.
 *
 * Units: one "world unit" equals one pixel of the pixel-art sprites. The renderer
 * scales the world up by a whole number so the art stays crisp on every screen.
 */
object GameConfig {
    /** The smallest world area that is always visible; extra space shows more scenery. */
    const val MIN_WORLD_WIDTH = 320f
    const val MIN_WORLD_HEIGHT = 180f
    /** In portrait the world is narrower, so the art stays big enough to see. */
    const val PORTRAIT_MIN_WORLD_WIDTH = 240f
    /** In portrait the ground sits this fraction of the screen up from the bottom. */
    const val PORTRAIT_GROUND_FRACTION = 0.36f

    /** Height of the ground strip at the bottom of the screen (landscape). */
    const val GROUND_HEIGHT = 30f

    /** Horizontal position of the dinosaur's left edge. */
    const val DINO_X = 36f

    // Physics (world units per second, per second squared)
    const val GRAVITY = 1600f
    const val JUMP_VELOCITY = 470f
    /** Gravity multiplier while the player swipes down in mid-air (fast drop). */
    const val FAST_FALL_MULTIPLIER = 3.2f
    /** A swipe down this soon after a jump cancels the jump (the tap was part of the swipe). */
    const val JUMP_CANCEL_WINDOW = 0.12f
    /** A swipe keeps the dino ducked at least this long, even if the finger lifts at once. */
    const val MIN_DUCK_TIME = 0.5f

    // Speed and difficulty
    const val START_SPEED = 150f
    const val MAX_SPEED = 340f
    /** Speed gained per point of score. */
    const val SPEED_PER_SCORE = 0.12f
    /** Score earned per world unit travelled (about 12 points a second at the start). */
    const val SCORE_PER_UNIT = 0.08f

    // Obstacle spacing
    /** Empty distance before the first obstacle so the player can get ready. */
    const val FIRST_OBSTACLE_DISTANCE = 260f
    /** Minimum gap between obstacles, in seconds of travel at the current speed. */
    const val MIN_GAP_SECONDS = 0.85f
    const val MIN_GAP_UNITS = 125f
    /** Random extra gap, as a fraction of the minimum gap. Shrinks as speed rises. */
    const val MAX_EXTRA_GAP_FACTOR = 1.3f
    const val MIN_EXTRA_GAP_FACTOR = 0.5f

    /** Score from which birds can appear, and tall obstacles. */
    const val BIRD_MIN_SCORE = 200
    const val TALL_OBSTACLE_MIN_SCORE = 80
    /** Birds fly a little faster than the ground scrolls. */
    const val BIRD_EXTRA_SPEED = 30f

    /** Maximum frame time accepted, so a hiccup never teleports obstacles through the dino. */
    const val MAX_FRAME_TIME = 1f / 30f
}
