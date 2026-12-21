package com.forestrunner.game.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.focusable
import androidx.compose.foundation.gestures.awaitEachGesture
import androidx.compose.foundation.gestures.awaitFirstDown
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.withFrameNanos
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.input.key.Key
import androidx.compose.ui.input.key.KeyEventType
import androidx.compose.ui.input.key.key
import androidx.compose.ui.input.key.onKeyEvent
import androidx.compose.ui.input.key.type
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LifecycleEventEffect
import com.forestrunner.game.R
import com.forestrunner.game.render.GameRenderer
import com.forestrunner.game.ui.theme.ForestColors
import com.forestrunner.game.ui.theme.pixelText

/** Distance a finger must travel downwards to count as a "swipe down". */
private val SWIPE_THRESHOLD = 28.dp

@Composable
fun GameScreen(vm: GameViewModel, renderer: GameRenderer, bestScore: Int) {
    // Pause automatically when the app goes to the background.
    LifecycleEventEffect(Lifecycle.Event.ON_PAUSE) {
        if (vm.gameOver == null) vm.pause()
    }

    val focus = remember { FocusRequester() }
    LaunchedEffect(Unit) { focus.requestFocus() }

    Box(Modifier.fillMaxSize()) {
        // The game layer takes touches; the HUD and panels sit above it as siblings, so
        // their buttons get their own touches and never trigger a jump.
        GameCanvas(
            vm.engine,
            renderer,
            Modifier.pointerInput(vm) {
                val threshold = SWIPE_THRESHOLD.toPx()
                awaitEachGesture {
                    val down = awaitFirstDown()
                    // Jump on touch-down for zero input lag. If the finger then swipes
                    // down, the engine cancels that fresh jump and ducks instead.
                    vm.jump()
                    var ducking = false
                    while (true) {
                        val event = awaitPointerEvent()
                        val change = event.changes.firstOrNull { it.id == down.id } ?: break
                        if (!ducking && change.position.y - down.position.y > threshold) {
                            ducking = true
                            vm.startDuck()
                        }
                        if (!change.pressed) break
                    }
                    if (ducking) vm.endDuck()
                }
            }
            // Keyboard support (emulator, Chromebooks): Space/Up = jump, Down = duck.
            .focusRequester(focus)
            .focusable()
            .onKeyEvent { e ->
                when {
                    e.type == KeyEventType.KeyDown && (e.key == Key.Spacebar || e.key == Key.DirectionUp || e.key == Key.W) -> {
                        vm.jump(); true
                    }
                    e.type == KeyEventType.KeyDown && (e.key == Key.DirectionDown || e.key == Key.S) -> {
                        vm.startDuck(); true
                    }
                    e.type == KeyEventType.KeyUp && (e.key == Key.DirectionDown || e.key == Key.S) -> {
                        vm.endDuck(); true
                    }
                    else -> false
                }
            },
        )
        if (vm.gameOver == null) Hud(vm, bestScore)

        val result = vm.gameOver
        when {
            result != null -> GameOverPanel(
                score = result.score,
                best = maxOf(bestScore, result.score),
                isNewBest = result.isNewBest,
                onRestart = vm::restart,
                onMenu = vm::goToMenu,
            )
            vm.isPaused -> PausedPanel()
        }
    }
}

@Composable
private fun Hud(vm: GameViewModel, bestScore: Int) {
    // The score changes every frame; poll it per frame so only this text recomposes.
    var score by remember { mutableIntStateOf(0) }
    LaunchedEffect(vm.engine) {
        while (true) withFrameNanos { score = vm.engine.score }
    }
    Row(
        Modifier
            .fillMaxWidth()
            .safeDrawingPadding()
            .padding(horizontal = 16.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        if (!vm.isPaused) {
            Box(
                Modifier
                    .size(40.dp)
                    .background(Color(0x55000000))
                    .border(2.dp, ForestColors.Cream)
                    .clickable { vm.pause() }
                    .semantics { contentDescription = "Pause" },
                contentAlignment = Alignment.Center,
            ) {
                Text("II", style = pixelText(16))
            }
        }
        Spacer(Modifier.weight(1f))
        Text(
            "HI %05d  %05d".format(maxOf(bestScore, 0), score),
            style = pixelText(18, Color.White),
            modifier = Modifier
                .background(Color(0x55000000))
                .padding(horizontal = 10.dp, vertical = 4.dp),
        )
    }
}

@Composable
private fun PausedPanel() {
    Column(
        Modifier
            .fillMaxSize()
            .background(Color(0x88000000)),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center,
    ) {
        ShadowText(stringResource(R.string.paused), size = 34)
        Spacer(Modifier.height(10.dp))
        Text(stringResource(R.string.tap_to_resume), style = pixelText(16, Color.White))
    }
}

@Composable
private fun GameOverPanel(
    score: Int,
    best: Int,
    isNewBest: Boolean,
    onRestart: () -> Unit,
    onMenu: () -> Unit,
) {
    Box(
        Modifier
            .fillMaxSize()
            .background(Color(0x66000000))
            .safeDrawingPadding(),
        contentAlignment = Alignment.Center,
    ) {
        Column(
            Modifier
                .widthIn(max = 420.dp)
                .verticalScroll(rememberScrollState())
                .padding(16.dp)
                .background(ForestColors.Panel)
                .border(3.dp, ForestColors.Leaf)
                .padding(horizontal = 28.dp, vertical = 20.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            ShadowText(stringResource(R.string.game_over), size = 32, color = ForestColors.Orange)
            Spacer(Modifier.height(12.dp))
            Text(stringResource(R.string.score, score), style = pixelText(20, Color.White))
            Spacer(Modifier.height(4.dp))
            Text(stringResource(R.string.best_score, best), style = pixelText(18, ForestColors.Cream))
            if (isNewBest) {
                Spacer(Modifier.height(6.dp))
                Text(stringResource(R.string.new_best), style = pixelText(16, ForestColors.Leaf))
            }
            Spacer(Modifier.height(18.dp))
            PixelButton(stringResource(R.string.restart), onClick = onRestart)
            Spacer(Modifier.height(10.dp))
            PixelButton(stringResource(R.string.main_menu), onClick = onMenu, color = ForestColors.Cream)
        }
    }
}
