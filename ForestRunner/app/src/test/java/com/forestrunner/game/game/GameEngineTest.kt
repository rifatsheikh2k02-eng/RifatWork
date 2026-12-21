package com.forestrunner.game.game

import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test
import kotlin.random.Random

class GameEngineTest {

    private lateinit var engine: GameEngine
    private val frame = 1f / 60f

    @Before
    fun setUp() {
        engine = GameEngine(Random(42))
        engine.setViewport(400f, 180f)
    }

    private fun run(seconds: Float) {
        var t = 0f
        while (t < seconds) { engine.update(frame); t += frame }
    }

    @Test
    fun `score increases while running`() {
        run(2f)
        assertTrue(engine.score > 15)
        assertEquals(GameStatus.RUNNING, engine.status)
    }

    @Test
    fun `jump leaves the ground and lands again`() {
        engine.jump()
        engine.update(frame)
        assertFalse(engine.dino.isOnGround)
        var peak = 0f
        repeat(120) { engine.update(frame); peak = maxOf(peak, engine.dino.altitude) }
        assertTrue("peak was $peak", peak > 50f)
        assertTrue(engine.dino.isOnGround)
    }

    @Test
    fun `cannot double jump`() {
        engine.jump()
        repeat(10) { engine.update(frame) }
        val v = engine.dino.velocity
        engine.jump()
        assertEquals(v, engine.dino.velocity, 0.0001f)
    }

    @Test
    fun `swipe down right after a tap cancels the jump and ducks`() {
        engine.jump()
        engine.update(frame)
        engine.startDuck()
        assertTrue(engine.dino.isOnGround)
        assertTrue(engine.dino.isDucking)
    }

    @Test
    fun `swipe down in mid air falls faster`() {
        engine.jump()
        repeat(15) { engine.update(frame) }
        engine.startDuck()
        var frames = 0
        while (!engine.dino.isOnGround) { engine.update(frame); frames++ }
        // A normal jump would need about 20 more frames from this point.
        assertTrue("took $frames frames", frames < 12)
    }

    @Test
    fun `duck lasts a minimum time after a quick swipe`() {
        engine.startDuck()
        engine.endDuck()
        engine.update(frame)
        assertTrue(engine.dino.isDucking)
        run(0.6f)
        assertFalse(engine.dino.isDucking)
    }

    @Test
    fun `hitting a rock ends the game and reports the score`() {
        var reported = -1
        engine.onGameOver = { reported = it }
        engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_SMALL, GameConfig.DINO_X + 30f))
        run(1f)
        assertEquals(GameStatus.GAME_OVER, engine.status)
        assertEquals(engine.score, reported)
    }

    @Test
    fun `jumping clears a rock`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_SMALL, GameConfig.DINO_X + 45f))
        engine.jump()
        run(1f)
        assertEquals(GameStatus.RUNNING, engine.status)
    }

    @Test
    fun `ducking passes under a mid-height bird but standing does not`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.BIRD, GameConfig.DINO_X + 40f, BirdHeight.MID.altitude))
        engine.startDuck()
        repeat(60) { engine.update(frame); engine.startDuck() }
        assertEquals(GameStatus.RUNNING, engine.status)

        val standing = GameEngine(Random(1)).apply { setViewport(400f, 180f) }
        standing.addObstacleForTest(Obstacle(ObstacleType.BIRD, GameConfig.DINO_X + 40f, BirdHeight.MID.altitude))
        repeat(60) { standing.update(frame) }
        assertEquals(GameStatus.GAME_OVER, standing.status)
    }

    @Test
    fun `standing passes under a high bird`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.BIRD, GameConfig.DINO_X + 40f, BirdHeight.HIGH.altitude))
        run(1f)
        assertEquals(GameStatus.RUNNING, engine.status)
    }

    @Test
    fun `game over stops the simulation`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_LARGE, GameConfig.DINO_X + 5f))
        engine.update(frame)
        assertEquals(GameStatus.GAME_OVER, engine.status)
        val score = engine.rawScore
        run(1f)
        assertEquals(score, engine.rawScore, 0f)
        engine.jump()
        assertTrue(engine.dino.isOnGround)
    }

    @Test
    fun `reset starts a fresh run`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_LARGE, GameConfig.DINO_X + 5f))
        run(0.5f)
        engine.reset()
        assertEquals(GameStatus.RUNNING, engine.status)
        assertEquals(0, engine.score)
        assertTrue(engine.obstacles.isEmpty())
        assertEquals(GameConfig.START_SPEED, engine.speed, 0f)
    }

    @Test
    fun `pause freezes the game and a tap resumes it`() {
        run(0.5f)
        engine.pause()
        val score = engine.rawScore
        run(1f)
        assertEquals(score, engine.rawScore, 0f)
        engine.jump() // tap while paused resumes, without jumping
        assertEquals(GameStatus.RUNNING, engine.status)
        assertTrue(engine.dino.isOnGround)
    }

    @Test
    fun `speed grows with score and is capped`() {
        engine.setScoreForTest(500f)
        engine.update(frame)
        assertTrue(engine.speed > GameConfig.START_SPEED)
        engine.setScoreForTest(100_000f)
        engine.update(frame)
        assertEquals(GameConfig.MAX_SPEED, engine.speed, 0f)
    }

    @Test
    fun `gaps always leave room to land and jump again`() {
        val airTime = 2f * GameConfig.JUMP_VELOCITY / GameConfig.GRAVITY
        for (score in listOf(0f, 400f, 900f, 1500f, 5000f)) {
            engine.setScoreForTest(score)
            engine.update(frame)
            repeat(200) {
                val gap = engine.nextGap()
                assertTrue("gap $gap too short at speed ${engine.speed}", gap > engine.speed * airTime)
            }
        }
    }

    @Test
    fun `no birds or tall obstacles at the very start`() {
        repeat(500) {
            val o = engine.createRandomObstacle(400f)
            assertFalse(o.type.flying)
            assertFalse(o.type.tall)
        }
    }

    @Test
    fun `birds appear later in the run`() {
        engine.setScoreForTest(GameConfig.BIRD_MIN_SCORE + 1f)
        val types = (1..500).map { engine.createRandomObstacle(400f).type }.toSet()
        assertTrue(ObstacleType.BIRD in types)
    }

    @Test
    fun `obstacles spawn off screen and scroll past`() {
        run(4f)
        assertTrue(engine.obstacles.isNotEmpty() || engine.status == GameStatus.GAME_OVER)
    }

    @Test
    fun `menu engine never spawns obstacles or scores`() {
        val menu = GameEngine(Random(3), spawnObstacles = false)
        repeat(600) { menu.update(frame) }
        assertTrue(menu.obstacles.isEmpty())
        assertEquals(0, menu.score)
        assertTrue(menu.distance > 0f)
    }

    @Test
    fun `huge frame times are clamped`() {
        engine.addObstacleForTest(Obstacle(ObstacleType.ROCK_SMALL, GameConfig.DINO_X + 30f))
        engine.update(5f) // a long stall must not teleport the rock through the dino
        assertTrue(engine.obstacles.first().x > GameConfig.DINO_X)
    }

    @Test
    fun `portrait raises the ground and landscape keeps a thin strip`() {
        engine.setViewport(266f, 600f)
        assertTrue(engine.isPortrait)
        assertTrue(engine.groundY < 600f * 0.7f)
        engine.setViewport(400f, 180f)
        assertEquals(180f - GameConfig.GROUND_HEIGHT, engine.groundY, 0f)
    }
}
