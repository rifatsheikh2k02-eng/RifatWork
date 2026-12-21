package com.forestrunner.game.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.unit.dp
import com.forestrunner.game.R
import com.forestrunner.game.game.GameEngine
import com.forestrunner.game.render.GameRenderer
import com.forestrunner.game.ui.theme.ForestColors
import com.forestrunner.game.ui.theme.pixelText

@Composable
fun MainMenuScreen(
    engine: GameEngine,
    renderer: GameRenderer,
    bestScore: Int,
    onPlay: () -> Unit,
) {
    Box(Modifier.fillMaxSize()) {
        // The forest keeps scrolling behind the menu, with the dino running and no obstacles.
        GameCanvas(engine, renderer)
        Box(
            Modifier
                .fillMaxSize()
                .background(Brush.verticalGradient(listOf(Color(0x66000000), Color.Transparent, Color.Transparent)))
        )
        Column(
            Modifier
                .fillMaxSize()
                .safeDrawingPadding()
                .verticalScroll(rememberScrollState())
                .padding(24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center,
        ) {
            ShadowText(stringResource(R.string.title), size = 40)
            Spacer(Modifier.height(8.dp))
            Text(
                stringResource(R.string.best_score, bestScore),
                style = pixelText(18, ForestColors.Cream),
            )
            Spacer(Modifier.height(24.dp))
            PixelButton(stringResource(R.string.play), onClick = onPlay)
            Spacer(Modifier.height(16.dp))
            Text(
                stringResource(R.string.how_to_play),
                style = pixelText(13, Color.White),
                modifier = Modifier
                    .background(Color(0x66000000))
                    .padding(horizontal = 10.dp, vertical = 4.dp),
            )
        }
    }
}
