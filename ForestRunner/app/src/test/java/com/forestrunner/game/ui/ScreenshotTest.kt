package com.forestrunner.game.ui

import android.graphics.Bitmap
import android.graphics.Canvas
import androidx.compose.ui.test.junit4.createAndroidComposeRule
import androidx.compose.ui.test.onNodeWithText
import androidx.compose.ui.test.performClick
import androidx.lifecycle.ViewModelProvider
import androidx.test.ext.junit.runners.AndroidJUnit4
import com.forestrunner.game.MainActivity
import com.forestrunner.game.game.BirdHeight
import com.forestrunner.game.game.GameConfig
import com.forestrunner.game.game.Obstacle
import com.forestrunner.game.game.ObstacleType
import org.junit.Before
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.annotation.Config
import org.robolectric.annotation.GraphicsMode
import java.io.File

/**
 * Renders each screen and time of day to PNG files in app/build/screenshots/,
 * so the art can be reviewed without a phone or emulator.
 */
@RunWith(AndroidJUnit4::class)
@GraphicsMode(GraphicsMode.Mode.NATIVE)
@Config(qualifiers = "w800dp-h360dp-land-xhdpi")
class ScreenshotTest {

    @get:Rule
    val rule = createAndroidComposeRule<MainActivity>()

    private val vm: GameViewModel
        get() = ViewModelProvider(rule.activity)[GameViewModel::class.java]

    private val outDir = File("build/screenshots").apply { mkdirs() }

    @Before
    fun setUp() {
        rule.mainClock.autoAdvance = false
        rule.mainClock.advanceTimeBy(500)
    }

    private fun save(name: String) {
        // Draw the window straight into a bitmap (captureToImage needs an auto-advancing clock).
        lateinit var bmp: Bitmap
        rule.runOnUiThread {
            val view = rule.activity.window.decorView
            bmp = Bitmap.createBitmap(view.width, view.height, Bitmap.Config.ARGB_8888)
            view.draw(Canvas(bmp))
        }
        File(outDir, "$name.png").outputStream().use { bmp.compress(Bitmap.CompressFormat.PNG, 100, it) }
    }

    private fun sceneAt(score: Float, name: String) {
        rule.onNodeWithText("PLAY").performClick()
        rule.mainClock.advanceTimeBy(1500)
        val e = vm.engine
        e.setScoreForTest(score)
        e.addObstacleForTest(Obstacle(ObstacleType.CACTUS, 150f))
        e.addObstacleForTest(Obstacle(ObstacleType.BIRD, 250f, BirdHeight.MID.altitude))
        e.addObstacleForTest(Obstacle(ObstacleType.ROCK_LARGE, 330f))
        e.jump()
        rule.mainClock.advanceTimeBy(160)
        e.pause() // freeze the frame (engine only, so no pause panel is shown)
        rule.mainClock.advanceTimeBy(50)
        save(name)
    }

    @Test fun menu() = save("1_menu")
    @Test fun day() = sceneAt(120f, "2_day")
    @Test fun sunset() = sceneAt(700f, "3_sunset")
    @Test fun night() = sceneAt(1300f, "4_night")

    @Test
    fun gameOver() {
        rule.onNodeWithText("PLAY").performClick()
        rule.mainClock.advanceTimeBy(800)
        vm.engine.addObstacleForTest(Obstacle(ObstacleType.STUMP, GameConfig.DINO_X + 30f))
        rule.mainClock.advanceTimeBy(800)
        save("5_game_over")
    }

    @Test
    @Config(qualifiers = "w400dp-h800dp-port-xhdpi")
    fun portrait() = sceneAt(300f, "6_portrait")
}
