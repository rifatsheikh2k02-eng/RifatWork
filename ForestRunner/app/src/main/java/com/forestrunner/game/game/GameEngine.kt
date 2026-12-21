package com.forestrunner.game.game

import kotlin.random.Random

enum class GameStatus { RUNNING, PAUSED, GAME_OVER }

/**
 * The whole game simulation, in plain Kotlin with no Android dependencies, so it
 * can be unit-tested on the JVM. The UI calls [update] once per frame and draws
 * whatever state this class holds.
 *
 * @param spawnObstacles false for the animated main-menu background.
 */
class GameEngine(
    private val random: Random = Random.Default,
    private val spawnObstacles: Boolean = true,
) {
    val dino = Dino()
    private val _obstacles = mutableListOf<Obstacle>()
    val obstacles: List<Obstacle> get() = _obstacles

    var status = GameStatus.RUNNING
        private set

    /** Exact score; use [score] for display. */
    var rawScore = 0f
        private set
    val score: Int get() = rawScore.toInt()

    /** World units travelled since the run started; drives background parallax. */
    var distance = 0f
        private set

    var speed = GameConfig.START_SPEED
        private set

    /** Total running time, for animations that should keep moving. */
    var time = 0f
        private set

    var worldWidth = GameConfig.MIN_WORLD_WIDTH
        private set
    var worldHeight = GameConfig.MIN_WORLD_HEIGHT
        private set
    /** Depth of the ground below the running line: a strip in landscape, deeper in portrait. */
    var groundDepth = GameConfig.GROUND_HEIGHT
        private set
    val groundY: Float get() = worldHeight - groundDepth
    val isPortrait: Boolean get() = worldHeight > worldWidth * 1.2f

    /** Distance left to travel before the next obstacle appears. */
    private var distanceToNextSpawn = GameConfig.FIRST_OBSTACLE_DISTANCE

    private var duckHeld = false
    private var duckTimer = 0f

    /** Called once when the dinosaur hits an obstacle, with the final score. */
    var onGameOver: ((Int) -> Unit)? = null

    fun setViewport(width: Float, height: Float) {
        worldWidth = width.coerceAtLeast(1f)
        worldHeight = height.coerceAtLeast(GameConfig.MIN_WORLD_HEIGHT)
        // In portrait, raise the ground so the action sits nearer the middle of the screen.
        groundDepth = if (isPortrait) {
            maxOf(GameConfig.GROUND_HEIGHT, worldHeight * GameConfig.PORTRAIT_GROUND_FRACTION)
        } else {
            GameConfig.GROUND_HEIGHT
        }
    }

    fun reset() {
        dino.reset()
        _obstacles.clear()
        status = GameStatus.RUNNING
        rawScore = 0f
        distance = 0f
        speed = GameConfig.START_SPEED
        time = 0f
        distanceToNextSpawn = GameConfig.FIRST_OBSTACLE_DISTANCE
        duckHeld = false
        duckTimer = 0f
    }

    // ------------------------------------------------------------------ input

    /** Tap: jump if on the ground. A tap while paused resumes instead. */
    fun jump() {
        when (status) {
            GameStatus.PAUSED -> { resume(); return }
            GameStatus.GAME_OVER -> return
            GameStatus.RUNNING -> Unit
        }
        if (dino.isOnGround) {
            dino.velocity = GameConfig.JUMP_VELOCITY
            dino.altitude = 0.01f
            dino.fastFalling = false
            dino.timeSinceJump = 0f
            dino.isDucking = false
        }
    }

    /** Swipe down: duck on the ground, or drop quickly from the air. */
    fun startDuck() {
        if (status != GameStatus.RUNNING) return
        duckHeld = true
        duckTimer = GameConfig.MIN_DUCK_TIME
        if (!dino.isOnGround) {
            if (dino.timeSinceJump < GameConfig.JUMP_CANCEL_WINDOW) {
                // The finger that started this swipe also triggered a jump on touch-down.
                // Treat it as a pure duck: put the dino straight back on the ground.
                dino.altitude = 0f
                dino.velocity = 0f
            } else {
                dino.fastFalling = true
            }
        }
        dino.isDucking = true
    }

    fun endDuck() {
        duckHeld = false
    }

    fun pause() {
        if (status == GameStatus.RUNNING) status = GameStatus.PAUSED
    }

    fun resume() {
        if (status == GameStatus.PAUSED) status = GameStatus.RUNNING
    }

    // ------------------------------------------------------------------ simulation

    fun update(frameSeconds: Float) {
        if (status != GameStatus.RUNNING) return
        val dt = frameSeconds.coerceIn(0f, GameConfig.MAX_FRAME_TIME)
        time += dt

        updateSpeedAndScore(dt)
        updateDino(dt)
        updateObstacles(dt)
        if (spawnObstacles) spawnIfNeeded(dt)
        checkCollisions()
    }

    private fun updateSpeedAndScore(dt: Float) {
        val travelled = speed * dt
        distance += travelled
        if (spawnObstacles) rawScore += travelled * GameConfig.SCORE_PER_UNIT
        speed = (GameConfig.START_SPEED + rawScore * GameConfig.SPEED_PER_SCORE)
            .coerceAtMost(GameConfig.MAX_SPEED)
    }

    private fun updateDino(dt: Float) {
        val d = dino
        d.runTime += dt * (speed / GameConfig.START_SPEED)
        if (d.timeSinceJump < Float.MAX_VALUE) d.timeSinceJump += dt

        if (duckTimer > 0f) duckTimer -= dt

        if (!d.isOnGround || d.velocity > 0f) {
            val gravity = GameConfig.GRAVITY * if (d.fastFalling) GameConfig.FAST_FALL_MULTIPLIER else 1f
            d.velocity -= gravity * dt
            d.altitude += d.velocity * dt
            if (d.altitude <= 0f) {
                d.altitude = 0f
                d.velocity = 0f
                d.fastFalling = false
            }
        }
        d.isDucking = duckHeld || duckTimer > 0f
    }

    private fun updateObstacles(dt: Float) {
        val iterator = _obstacles.iterator()
        while (iterator.hasNext()) {
            val o = iterator.next()
            o.age += dt
            val obstacleSpeed = if (o.type.flying) speed + GameConfig.BIRD_EXTRA_SPEED else speed
            o.x -= obstacleSpeed * dt
            if (o.right < -10f) iterator.remove()
        }
    }

    private fun spawnIfNeeded(dt: Float) {
        distanceToNextSpawn -= speed * dt
        if (distanceToNextSpawn > 0f) return

        val obstacle = createRandomObstacle(worldWidth + 8f)
        _obstacles += obstacle
        distanceToNextSpawn = obstacle.type.width + nextGap()
    }

    /** Gap after an obstacle: long enough to land and jump again, shorter as the game speeds up. */
    internal fun nextGap(): Float {
        val minGap = maxOf(speed * GameConfig.MIN_GAP_SECONDS, GameConfig.MIN_GAP_UNITS)
        val progress = ((speed - GameConfig.START_SPEED) / (GameConfig.MAX_SPEED - GameConfig.START_SPEED))
            .coerceIn(0f, 1f)
        val extraFactor = GameConfig.MAX_EXTRA_GAP_FACTOR +
            (GameConfig.MIN_EXTRA_GAP_FACTOR - GameConfig.MAX_EXTRA_GAP_FACTOR) * progress
        return minGap + random.nextFloat() * minGap * extraFactor
    }

    internal fun createRandomObstacle(x: Float): Obstacle {
        val allowBirds = score >= GameConfig.BIRD_MIN_SCORE
        val allowTall = score >= GameConfig.TALL_OBSTACLE_MIN_SCORE

        if (allowBirds && random.nextFloat() < 0.25f) {
            val roll = random.nextFloat()
            val height = when {
                roll < 0.4f -> BirdHeight.LOW
                roll < 0.85f -> BirdHeight.MID
                else -> BirdHeight.HIGH
            }
            return Obstacle(ObstacleType.BIRD, x, height.altitude)
        }

        val choices = ObstacleType.entries.filter { !it.flying && (allowTall || !it.tall) }
        return Obstacle(choices[random.nextInt(choices.size)], x)
    }

    private fun checkCollisions() {
        val dinoBoxes = dino.hitboxes(GameConfig.DINO_X, groundY)
        for (o in _obstacles) {
            if (o.x > GameConfig.DINO_X + Dino.DUCK_WIDTH || o.right < GameConfig.DINO_X) continue
            val hit = o.hitboxes(groundY).any { ob -> dinoBoxes.any { it.intersects(ob) } }
            if (hit) {
                status = GameStatus.GAME_OVER
                onGameOver?.invoke(score)
                return
            }
        }
    }

    // ------------------------------------------------------------------ test helpers

    internal fun addObstacleForTest(obstacle: Obstacle) {
        _obstacles += obstacle
    }

    internal fun setScoreForTest(value: Float) {
        rawScore = value
    }
}
