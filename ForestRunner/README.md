# Forest Runner

An offline 2D endless runner for Android. A pixel-art dinosaur runs through a forest
that turns from day (score 0-499) to sunset (500-999) to night (1000+).
Tap to jump, swipe down to duck. The best score is saved on the device.

No internet permission, no accounts, no servers. All artwork is original and drawn in code.

**Play it in the browser:** https://rifatsheikh2k02-eng.github.io/forest-runner.html
(a JavaScript + canvas port of this game, on my portfolio)

**Android app (debug APK):** https://rifatsheikh2k02-eng.github.io/games/forest-runner/ForestRunner.apk
It is a debug build, so Android asks you to allow installs from unknown sources.

## Open and run

1. Open this folder (`ForestRunner/`) in Android Studio (Narwhal 2025.1.x or newer).
2. Let Gradle sync. Android Studio installs the SDK pieces it needs (compile SDK 36).
3. Pick a phone or emulator and press **Run**.

Or install the ready-made debug APK on a phone: `adb install ForestRunner-debug.apk`
(or copy it to the phone and open it, allowing "install unknown apps").

## Project structure

```
app/src/main/java/com/forestrunner/game/
├── MainActivity.kt            Full-screen activity, hosts Compose
├── game/                      Pure Kotlin game logic (no Android code, unit-tested)
│   ├── GameConfig.kt          All tuning numbers: speed, gravity, gaps, scoring
│   ├── GameEngine.kt          Simulation: running, jump/duck, spawning, collisions, score
│   ├── Entities.kt            Dino, Obstacle, ObstacleType (sizes + hitboxes), Box
│   └── Environment.kt         Score -> day / sunset / night, with smooth blends
├── render/                    Drawing
│   ├── PixelArt.kt            All sprites as character grids + colour palette
│   ├── SpriteCache.kt         Turns the grids into bitmaps once
│   ├── ScenePalette.kt        Day, sunset and night colours and blending
│   └── GameRenderer.kt        Draws sky, sun/moon, stars, parallax forest, ground, sprites
├── data/
│   └── HighScoreRepository.kt Best score in Jetpack DataStore (on the device only)
└── ui/
    ├── ForestRunnerApp.kt     Screen switch (menu / game)
    ├── GameViewModel.kt       Holds the game across rotation; saves the high score
    ├── MainMenuScreen.kt      Title, Play, best score, animated forest behind
    ├── GameScreen.kt          Touch + keyboard controls, HUD, pause and game-over panels
    ├── Components.kt          Game loop canvas, pixel buttons, shadow text
    └── theme/Theme.kt         Colours and text styles
app/src/test/                  JVM tests: game logic, art sizes, touch controls, screenshots
tools/                         Python helpers: sprite preview, launcher icon generator
```

## How it works

- **Rendering:** one Compose `Canvas` redrawn every display frame (`withFrameNanos`).
  The world is measured in art pixels and scaled by a whole number, so the pixel art stays crisp.
  Landscape shows at least 320 x 180 world units; portrait narrows to 240 wide and raises the ground.
- **Controls:** the jump fires on touch-down so there is no lag. If the same finger then swipes
  down, the jump is cancelled and the dino ducks (it stays down at least 0.5 s, or while held).
  Swiping down in mid-air drops fast. Space/Up and Down also work on a keyboard.
- **Difficulty:** speed rises with score (150 up to 340 units/s), gaps shrink but always leave
  room to land and jump again. Tall obstacles start at 80 points, birds at 200.
- **Pausing:** the game pauses itself when the app goes to the background.

## Tests

```
./gradlew testDebugUnitTest
```

38 tests: game physics and collisions, difficulty and gap fairness, environment thresholds,
art/hitbox consistency, and Robolectric UI tests that tap, swipe, crash, restart and go back to
the menu. `ScreenshotTest` also writes PNGs of every screen to `app/build/screenshots/`.

## Builds

| What | Command | Output |
|------|---------|--------|
| Debug APK (for testing) | `./gradlew assembleDebug` | `app/build/outputs/apk/debug/app-debug.apk` |
| Release bundle (AAB) | `./gradlew bundleRelease` | `app/build/outputs/bundle/release/app-release.aab` |

The release build is minified and resource-shrunk with R8.

### Signing a release (when you are ready)

1. Create a keystore once and keep it safe (losing it means you can't update the app):
   `keytool -genkeypair -v -keystore forest-runner-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias forestrunner`
2. Copy `keystore.properties.example` to `keystore.properties` and fill in the passwords.
3. Run `./gradlew bundleRelease`. The AAB is signed automatically.

`keystore.properties` and `*.jks` are git-ignored. Without them the release AAB is built unsigned.

Before a public release: bump `versionCode` / `versionName` in `app/build.gradle.kts`.

## Changing the art

Sprites live in `render/PixelArt.kt` as text grids. Edit a grid, then preview with
`python3 tools/preview.py app/src/main/java/com/forestrunner/game/render/PixelArt.kt preview.png`
(needs Pillow). `tools/make_icon.py` regenerates the launcher icon from the dino sprite.
