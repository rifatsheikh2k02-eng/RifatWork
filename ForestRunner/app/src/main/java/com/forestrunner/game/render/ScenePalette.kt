package com.forestrunner.game.render

import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.lerp

/** The colours of one time of day. The renderer blends between these as the score grows. */
data class ScenePalette(
    val skyTop: Color,
    val skyBottom: Color,
    val hills: Color,
    val farTrees: Color,
    val nearTrees: Color,
    val nearTrunks: Color,
    val grassTop: Color,
    val grass: Color,
    val dirt: Color,
    val dirtDark: Color,
    /** Light colour multiplied onto sprites (white = no change). */
    val ambient: Color,
) {
    fun blend(other: ScenePalette, t: Float): ScenePalette {
        if (t <= 0f) return this
        if (t >= 1f) return other
        return ScenePalette(
            lerp(skyTop, other.skyTop, t),
            lerp(skyBottom, other.skyBottom, t),
            lerp(hills, other.hills, t),
            lerp(farTrees, other.farTrees, t),
            lerp(nearTrees, other.nearTrees, t),
            lerp(nearTrunks, other.nearTrunks, t),
            lerp(grassTop, other.grassTop, t),
            lerp(grass, other.grass, t),
            lerp(dirt, other.dirt, t),
            lerp(dirtDark, other.dirtDark, t),
            lerp(ambient, other.ambient, t),
        )
    }

    companion object {
        val DAY = ScenePalette(
            skyTop = Color(0xFF5EB8F0), skyBottom = Color(0xFFC4EBF8),
            hills = Color(0xFF9BD0A8), farTrees = Color(0xFF66A876),
            nearTrees = Color(0xFF3F7F4A), nearTrunks = Color(0xFF5A3A22),
            grassTop = Color(0xFF7CD155), grass = Color(0xFF4FA83C),
            dirt = Color(0xFF8A5A33), dirtDark = Color(0xFF6B4226),
            ambient = Color(0xFFFFFFFF),
        )
        val SUNSET = ScenePalette(
            skyTop = Color(0xFF6A4C9C), skyBottom = Color(0xFFFF9A4D),
            hills = Color(0xFFC07A6E), farTrees = Color(0xFF85574F),
            nearTrees = Color(0xFF4E3438), nearTrunks = Color(0xFF3A2522),
            grassTop = Color(0xFFC4AE4E), grass = Color(0xFF7F8A36),
            dirt = Color(0xFF7A4A2E), dirtDark = Color(0xFF5A3420),
            ambient = Color(0xFFFFD8B4),
        )
        val NIGHT = ScenePalette(
            skyTop = Color(0xFF070B26), skyBottom = Color(0xFF263070),
            hills = Color(0xFF1F2B52), farTrees = Color(0xFF15223D),
            nearTrees = Color(0xFF0B1729), nearTrunks = Color(0xFF09101C),
            grassTop = Color(0xFF2F6050), grass = Color(0xFF1E4038),
            dirt = Color(0xFF2B2232), dirtDark = Color(0xFF1C1624),
            ambient = Color(0xFF9CA8DA),
        )

        fun forProgress(sunset: Float, night: Float): ScenePalette =
            DAY.blend(SUNSET, sunset).blend(NIGHT, night)
    }
}
