package com.forestrunner.game.data

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.emptyPreferences
import androidx.datastore.preferences.core.intPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.catch
import kotlinx.coroutines.flow.map
import java.io.IOException

private val Context.gameDataStore: DataStore<Preferences> by preferencesDataStore(name = "forest_runner")

/** Saves the best score on the device with Jetpack DataStore. Nothing leaves the phone. */
class HighScoreRepository(private val context: Context) {

    val highScore: Flow<Int> = context.gameDataStore.data
        .catch { e -> if (e is IOException) emit(emptyPreferences()) else throw e }
        .map { prefs -> prefs[HIGH_SCORE] ?: 0 }

    /** Stores [score] if it beats the saved best. Returns true when it is a new best. */
    suspend fun submit(score: Int): Boolean {
        var isNewBest = false
        context.gameDataStore.edit { prefs ->
            val current = prefs[HIGH_SCORE] ?: 0
            if (score > current) {
                prefs[HIGH_SCORE] = score
                isNewBest = true
            }
        }
        return isNewBest
    }

    private companion object {
        val HIGH_SCORE = intPreferencesKey("high_score")
    }
}
