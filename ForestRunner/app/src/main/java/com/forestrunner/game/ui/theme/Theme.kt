package com.forestrunner.game.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

object ForestColors {
    val Leaf = Color(0xFF7CD155)
    val LeafDark = Color(0xFF2F6324)
    val Bark = Color(0xFF4C2C16)
    val Cream = Color(0xFFF3E9A6)
    val Ink = Color(0xFF14261A)
    val Panel = Color(0xE614261A)
    val Orange = Color(0xFFF58A2A)
}

/** Blocky monospace text that suits the pixel-art look without bundling a font file. */
val PixelFont = FontFamily.Monospace

fun pixelText(size: Int, color: Color = ForestColors.Cream) = TextStyle(
    fontFamily = PixelFont,
    fontWeight = FontWeight.Black,
    fontSize = size.sp,
    color = color,
    letterSpacing = (size / 8f).sp,
)

@Composable
fun ForestRunnerTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = darkColorScheme(
            primary = ForestColors.Leaf,
            onPrimary = ForestColors.Ink,
            background = ForestColors.Ink,
            surface = ForestColors.Ink,
        ),
        content = content,
    )
}
