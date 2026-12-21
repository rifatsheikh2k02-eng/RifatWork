package com.forestrunner.game.ui

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.interaction.collectIsPressedAsState
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.ui.graphics.RectangleShape
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.withFrameNanos
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Shadow
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.dp
import com.forestrunner.game.game.GameEngine
import com.forestrunner.game.render.GameRenderer
import com.forestrunner.game.ui.theme.ForestColors
import com.forestrunner.game.ui.theme.pixelText

/**
 * Runs [engine] once per display frame and draws it. The loop is tied to the
 * composition, so it stops by itself when the screen leaves.
 */
@Composable
fun GameCanvas(engine: GameEngine, renderer: GameRenderer, modifier: Modifier = Modifier) {
    var frameTime by remember { mutableLongStateOf(0L) }
    LaunchedEffect(engine) {
        var last = 0L
        while (true) {
            withFrameNanos { now ->
                if (last != 0L) engine.update((now - last) / 1_000_000_000f)
                last = now
                frameTime = now
            }
        }
    }
    Canvas(modifier.fillMaxSize()) {
        @Suppress("UNUSED_VARIABLE")
        val tick = frameTime // reading the frame time redraws the canvas every frame
        val scale = renderer.pixelScale(size)
        engine.setViewport(size.width / scale, size.height / scale)
        renderer.draw(this, engine)
    }
}

/** Chunky pixel-style button with a hard drop shadow that "presses in" when touched. */
@Composable
fun PixelButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    color: Color = ForestColors.Leaf,
) {
    val interaction = remember { MutableInteractionSource() }
    val pressed by interaction.collectIsPressedAsState()
    val shadow = 4.dp
    Box(
        modifier
            .padding(end = shadow, bottom = shadow)
            .drawBehind {
                if (!pressed) {
                    val o = shadow.toPx()
                    drawRect(ForestColors.Ink, topLeft = Offset(o, o), size = size)
                }
            }
            .offset { if (pressed) IntOffset(shadow.roundToPx(), shadow.roundToPx()) else IntOffset.Zero }
            .widthIn(min = 200.dp)
            .background(color, RectangleShape)
            .border(3.dp, ForestColors.Ink, RectangleShape)
            .clickable(interactionSource = interaction, indication = null, role = Role.Button, onClick = onClick)
            .padding(horizontal = 24.dp, vertical = 12.dp),
        contentAlignment = Alignment.Center,
    ) {
        Text(text, style = pixelText(20, ForestColors.Ink), textAlign = TextAlign.Center)
    }
}

/** Title text with a hard pixel shadow. */
@Composable
fun ShadowText(text: String, size: Int, modifier: Modifier = Modifier, color: Color = ForestColors.Cream) {
    Text(
        text = text,
        modifier = modifier,
        textAlign = TextAlign.Center,
        style = pixelText(size, color).copy(
            shadow = Shadow(ForestColors.Ink, Offset(size / 6f, size / 6f), blurRadius = 0f),
        ),
    )
}
