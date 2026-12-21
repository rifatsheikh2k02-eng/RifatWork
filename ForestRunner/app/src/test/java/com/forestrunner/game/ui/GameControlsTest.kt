package com.forestrunner.game.ui

import androidx.compose.ui.test.junit4.createAndroidComposeRule
import androidx.compose.ui.test.onNodeWithText
import androidx.compose.ui.test.onRoot
import androidx.compose.ui.test.performClick
import androidx.compose.ui.test.performTouchInput
import androidx.compose.ui.test.swipeDown
import androidx.lifecycle.ViewModelProvider
import androidx.test.ext.junit.runners.AndroidJUnit4
import com.forestrunner.game.MainActivity
import com.forestrunner.game.game.GameConfig
import com.forestrunner.game.game.GameStatus
import com.forestrunner.game.game.Obstacle
import com.forestrunner.game.game.ObstacleType
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.annotation.Config

/**
 * Drives the real app with simulated touches (on the JVM, via Robolectric):
 * menu -> play -> tap to jump -> swipe to duck -> crash -> restart / menu.
 */
@RunWith(AndroidJUnit4::class)
@Config(qualifiers = "w800dp-h400dp-land-xhdpi")
class GameControlsTest {

    @get:Rule
    val rule = createAndroidComposeRule<MainActivity>()

    private val vm: GameViewModel
        get() = ViewModelProvider(rule.activity)[GameViewModel::class.java]

    @Before
    fun setUp() {
        // The game loop never goes idle, so drive the clock by hand.
        rule.mainClock.autoAdvance = false
        rule.mainClock.advanceTimeBy(100)
    }

    private fun startGame() {
        rule.onNodeWithText("PLAY").performClick()
        rule.mainClock.advanceTimeBy(100)
        assertEquals(Screen.GAME, vm.screen)
    }

    @Test
    fun menuShowsTitleAndBestScore() {
        rule.onNodeWithText("FOREST RUNNER").assertExists()
        rule.onNodeWithText("BEST", substring = true).assertExists()
    }

    @Test
    fun tapMakesTheDinoJump() {
        startGame()
        rule.onRoot().performTouchInput { down(center); up() }
        rule.mainClock.advanceTimeBy(120)
        assertTrue("dino should be in the air", vm.engine.dino.altitude > 5f)
        rule.mainClock.advanceTimeBy(1200)
        assertTrue("dino should have landed", vm.engine.dino.isOnGround)
    }

    @Test
    fun swipeDownMakesTheDinoDuck() {
        startGame()
        rule.onRoot().performTouchInput { swipeDown(startY = centerY - 150f, endY = centerY + 150f, durationMillis = 80) }
        rule.mainClock.advanceTimeBy(50)
        assertTrue(vm.engine.dino.isDucking)
        assertTrue("a swipe must not leave the dino jumping", vm.engine.dino.altitude < 1f)
    }

    @Test
    fun crashShowsGameOverThenRestartAndMenuWork() {
        startGame()
        vm.engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_LARGE, GameConfig.DINO_X + 30f))
        rule.mainClock.advanceTimeBy(1000)
        assertEquals(GameStatus.GAME_OVER, vm.engine.status)
        rule.onNodeWithText("GAME OVER").assertExists()
        rule.onNodeWithText("RESTART").assertExists()

        rule.onNodeWithText("RESTART").performClick()
        rule.mainClock.advanceTimeBy(100)
        assertEquals(GameStatus.RUNNING, vm.engine.status)
        rule.onNodeWithText("GAME OVER").assertDoesNotExist()

        vm.engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_LARGE, GameConfig.DINO_X + 30f))
        rule.mainClock.advanceTimeBy(1000)
        rule.onNodeWithText("MAIN MENU").performClick()
        rule.mainClock.advanceTimeBy(100)
        assertEquals(Screen.MENU, vm.screen)
        rule.onNodeWithText("PLAY").assertExists()
    }

    @Test
    fun pauseButtonPausesAndTapResumes() {
        startGame()
        rule.mainClock.advanceTimeBy(500)
        vm.pause()
        rule.mainClock.advanceTimeBy(100)
        rule.onNodeWithText("PAUSED").assertExists()
        val score = vm.engine.rawScore
        rule.mainClock.advanceTimeBy(1000)
        assertEquals(score, vm.engine.rawScore, 0f)
        rule.onRoot().performTouchInput { down(center); up() }
        rule.mainClock.advanceTimeBy(100)
        assertEquals(GameStatus.RUNNING, vm.engine.status)
    }
}
