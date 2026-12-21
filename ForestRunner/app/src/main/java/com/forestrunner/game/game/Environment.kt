package com.forestrunner.game.game

/**
 * Score-based time of day.
 *
 * Score 0-499 is day, 500-999 sunset and 1000+ night. Each change starts at the
 * threshold and blends over [TRANSITION_SCORE] points, so the sky changes
 * smoothly while the run carries on.
 */
enum class TimeOfDay { DAY, SUNSET, NIGHT }

object Environment {
    const val SUNSET_SCORE = 500
    const val NIGHT_SCORE = 1000
    const val TRANSITION_SCORE = 80f

    fun timeOfDay(score: Int): TimeOfDay = when {
        score >= NIGHT_SCORE -> TimeOfDay.NIGHT
        score >= SUNSET_SCORE -> TimeOfDay.SUNSET
        else -> TimeOfDay.DAY
    }

    /** 0 = full day, 1 = full sunset. */
    fun sunsetAmount(score: Float): Float = ramp(score, SUNSET_SCORE.toFloat())

    /** 0 = not night, 1 = full night. */
    fun nightAmount(score: Float): Float = ramp(score, NIGHT_SCORE.toFloat())

    private fun ramp(score: Float, start: Float): Float {
        val t = ((score - start) / TRANSITION_SCORE).coerceIn(0f, 1f)
        return t * t * (3f - 2f * t) // smoothstep
    }
}
