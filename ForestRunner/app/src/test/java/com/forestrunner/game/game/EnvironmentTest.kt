package com.forestrunner.game.game

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class EnvironmentTest {

    @Test
    fun `time of day follows the score thresholds`() {
        assertEquals(TimeOfDay.DAY, Environment.timeOfDay(0))
        assertEquals(TimeOfDay.DAY, Environment.timeOfDay(499))
        assertEquals(TimeOfDay.SUNSET, Environment.timeOfDay(500))
        assertEquals(TimeOfDay.SUNSET, Environment.timeOfDay(999))
        assertEquals(TimeOfDay.NIGHT, Environment.timeOfDay(1000))
        assertEquals(TimeOfDay.NIGHT, Environment.timeOfDay(25_000))
    }

    @Test
    fun `day stays pure day until 500`() {
        assertEquals(0f, Environment.sunsetAmount(499.9f), 0f)
        assertEquals(0f, Environment.nightAmount(999.9f), 0f)
    }

    @Test
    fun `transitions are smooth and finish`() {
        var previous = 0f
        var s = 500f
        while (s <= 600f) {
            val v = Environment.sunsetAmount(s)
            assertTrue(v >= previous)
            assertTrue("jump at $s", v - previous < 0.05f)
            previous = v
            s += 1f
        }
        assertEquals(1f, Environment.sunsetAmount(600f), 0f)
        assertEquals(1f, Environment.nightAmount(1100f), 0f)
    }
}
