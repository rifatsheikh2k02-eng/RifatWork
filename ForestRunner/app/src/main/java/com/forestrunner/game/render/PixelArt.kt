package com.forestrunner.game.render

/**
 * Original pixel-art assets for Forest Runner, stored as character grids.
 *
 * Every character maps to an ARGB colour in [PALETTE]; '.' is transparent.
 * Keeping the art in code means there are no binary image files to manage,
 * the art scales crisply to any screen, and it is easy to tweak by hand.
 * [SpriteCache] turns each grid into a bitmap once at start-up.
 */
class PixelSprite(val rows: List<String>) {
    val width: Int = rows.maxOf { it.length }
    val height: Int = rows.size
}

private fun sprite(vararg rows: String) = PixelSprite(rows.toList())

object PixelArt {

    val PALETTE: Map<Char, Long> = mapOf(
        // Dinosaur
        'D' to 0xFF1C3A1E, // outline
        'G' to 0xFF5DBB46, // body
        'L' to 0xFF93DE6E, // highlight
        'B' to 0xFFF3E9A6, // belly
        'W' to 0xFFFFFFFF, // eye white
        'K' to 0xFF141414, // pupil / dark detail
        'O' to 0xFFF58A2A, // back spikes
        'P' to 0xFFE8707A, // mouth / cheek
        // Rocks
        'S' to 0xFF8C929C,
        's' to 0xFF5C626D,
        'h' to 0xFFC5CAD2,
        // Moss
        'm' to 0xFF4F8F3A,
        'n' to 0xFF2F6324,
        // Wood
        'T' to 0xFF7B4A28,
        't' to 0xFF4C2C16,
        'r' to 0xFFD4A566,
        'q' to 0xFFB5834A,
        // Cactus
        'C' to 0xFF3FA35B,
        'c' to 0xFF23703A,
        'p' to 0xFFEAF3C6,
        // Bird
        'F' to 0xFF3E63B8,
        'f' to 0xFF233A78,
        'Y' to 0xFFF6B93B,
        'w' to 0xFFA9C2F0,
        // Mushroom
        'X' to 0xFFD9463B,
        'x' to 0xFF9E2A22,
        'u' to 0xFFF7EEDC,
        // Scenery
        'E' to 0xFFFFFFFF, // cloud
        'e' to 0xFFDDE7F0, // cloud shade
    )

    // ---------------------------------------------------------------- Dinosaur (20 x 20)

    val dinoRun1 = sprite(
        "............DDDDDD..",
        "...........DGLLGGGD.",
        "...........DGWKGGGGD",
        "...........DGKKGGGGD",
        "...........DGGGGGGGD",
        "...........DGGGGPPPD",
        "...........DGGGGDDD.",
        "..........OGGGGD....",
        ".........OOGGGGD....",
        ".O.....OOGGGGGGGD...",
        "DGO..OODGGGGGGGDGD..",
        "DGGOODGGGGGGBBGDDD..",
        ".DGGGGGGGGGBBBBD....",
        "..DGGGGGGGGBBBBD....",
        "...DDGGGGGGBBBD.....",
        ".....DGGGGGGGD......",
        "......DGGDDGGD......",
        "......DGGD.DGGD.....",
        "......DGD...DDD.....",
        "......DDD...........",
    )

    val dinoRun2 = sprite(
        "............DDDDDD..",
        "...........DGLLGGGD.",
        "...........DGWKGGGGD",
        "...........DGKKGGGGD",
        "...........DGGGGGGGD",
        "...........DGGGGPPPD",
        "...........DGGGGDDD.",
        "..........OGGGGD....",
        ".........OOGGGGD....",
        ".O.....OOGGGGGGGD...",
        "DGO..OODGGGGGGGDGD..",
        "DGGOODGGGGGGBBGDDD..",
        ".DGGGGGGGGGBBBBD....",
        "..DGGGGGGGGBBBBD....",
        "...DDGGGGGGBBBD.....",
        ".....DGGGGGGGD......",
        "......DGGDDGGD......",
        ".....DGGD..DGD......",
        ".....DDD...DGD......",
        "...........DDD......",
    )

    /** Mid-air pose: both legs tucked. Also used on the Game Over screen. */
    val dinoJump = sprite(
        "............DDDDDD..",
        "...........DGLLGGGD.",
        "...........DGWKGGGGD",
        "...........DGKKGGGGD",
        "...........DGGGGGGGD",
        "...........DGGGGPPPD",
        "...........DGGGGDDD.",
        "..........OGGGGD....",
        ".........OOGGGGD....",
        ".O.....OOGGGGGGGD...",
        "DGO..OODGGGGGGGDGD..",
        "DGGOODGGGGGGBBGDDD..",
        ".DGGGGGGGGGBBBBD....",
        "..DGGGGGGGGBBBBD....",
        "...DDGGGGGGBBBD.....",
        ".....DGGGGGGGD......",
        "......DGGDGGGD......",
        "......DGGGDGGD......",
        ".......DDD.DDD......",
        "....................",
    )

    /** Shown when the dino hits an obstacle (X eyes). */
    val dinoHit = sprite(
        "............DDDDDD..",
        "...........DGLLGGGD.",
        "...........DKGKGGGGD",
        "...........DGKGGGGGD",
        "...........DKGKGGGGD",
        "...........DGGGPPPPD",
        "...........DGGGPKKKD",
        "..........OGGGGDDDD.",
        ".........OOGGGGD....",
        ".O.....OOGGGGGGGD...",
        "DGO..OODGGGGGGGDGD..",
        "DGGOODGGGGGGBBGDDD..",
        ".DGGGGGGGGGBBBBD....",
        "..DGGGGGGGGBBBBD....",
        "...DDGGGGGGBBBD.....",
        ".....DGGGGGGGD......",
        "......DGGDDGGD......",
        "......DGGD.DGGD.....",
        "......DGD...DDD.....",
        "......DDD...........",
    )

    // ---------------------------------------------------------------- Ducking dinosaur (26 x 12)

    val dinoDuck1 = sprite(
        "..................DDDDDD..",
        ".O..O..O.........DGLLGGGD.",
        "DOOOOOOOOODDDDDDDDGWKGGGGD",
        "DGGGGGGGGGGGGGGGGGGKKGGGGD",
        ".DGGGGGGGGGGGGGGGGGGGPPPPD",
        "..DGGGGGGGBBBBBBBBGGGDDDD.",
        "...DDGGGGBBBBBBBBBGD......",
        ".....DGGGGGGGGGGGGD.......",
        "......DGGDDDDGGD..........",
        "......DGGD...DGGD.........",
        "......DGD.....DDD.........",
        "......DDD.................",
    )

    val dinoDuck2 = sprite(
        "..................DDDDDD..",
        ".O..O..O.........DGLLGGGD.",
        "DOOOOOOOOODDDDDDDDGWKGGGGD",
        "DGGGGGGGGGGGGGGGGGGKKGGGGD",
        ".DGGGGGGGGGGGGGGGGGGGPPPPD",
        "..DGGGGGGGBBBBBBBBGGGDDDD.",
        "...DDGGGGBBBBBBBBBGD......",
        ".....DGGGGGGGGGGGGD.......",
        "......DGGDDDDGGD..........",
        ".....DGGD....DGD..........",
        ".....DDD.....DGD..........",
        ".............DDD..........",
    )

    // ---------------------------------------------------------------- Ground obstacles

    /** Small mossy rock (14 x 10). */
    val rockSmall = sprite(
        ".....mmmm.....",
        "...mmnnmSs....",
        "..sShhmSSSs...",
        ".sShhSSSSSSs..",
        ".sShSSSSSSSs..",
        "sSSSSSSSSSSSs.",
        "sSSSSSSSsSSSSs",
        "sSSSSSSsSSSSSs",
        "ssSSSSSSSSSSss",
        ".ssssssssssss.",
    )

    /** Pair of large boulders (24 x 14). */
    val rockLarge = sprite(
        "......mmmmm.............",
        "....mmnnmmSs............",
        "...sShhmmSSSs...........",
        "..sShhSSSSSSSs...mmm....",
        "..sShSSSSSSSSs.mmnmSs...",
        ".sShSSSSSSSSSSssShhSSs..",
        ".sSSSSSSSSSsSSSsShSSSSs.",
        "sSSSSSSSSSsSSSSsSSSSSSs.",
        "sSSSSSSSSSSSSSSsSSSSsSSs",
        "sSSSSSSSSSSSSSSsSSSsSSSs",
        "sSSSSSSSSSSSSSsSSSSSSSSs",
        "ssSSSSSSSSSSSssSSSSSSSss",
        "ssSSSSSSSSSSSssSSSSSSSss",
        ".ssssssssssssss.sssssss.",
    )

    /** Cut tree stump with rings (16 x 18). */
    val stump = sprite(
        "..tttttttttttt..",
        ".trrrrrrrrrrrrt.",
        ".trqqqqqqqqqqrt.",
        ".trqrrrrrrrrqrt.",
        ".trrrrrrrrrrrrt.",
        "..tTTTTTTTTTTt..",
        "..tTTtTTTTtTTt..",
        "..tTTtTTTTtTTt..",
        "..tTTtTTmmtTTt..",
        "..tTTTTmnnmTTt..",
        "..tTTtTTTTtTTt..",
        "..tTTtTTTTtTTt..",
        "..tTTtTTTTTTTt..",
        "..tTTTTTTtTTTt..",
        "..tTTtTTTtTTTt..",
        ".ttTTtTTTtTTTtt.",
        "tTTTTtTTTTTTTTTt",
        "tttttttttttttttt",
    )

    /** Fallen hollow log (28 x 12). */
    val log = sprite(
        "...tttttttttttttttttttttt...",
        "..tTTTTTTTTTTTTTTmmmTTTTTt..",
        ".tTTtTTTTTTtTTTTmnnmmTTTTtr.",
        "tTTTTTTtTTTTTTTTTTTTTTTTtrqr",
        "tTTTTTTTTTTTTTtTTTTTTTTTtqtq",
        "tTTtTTTTTTTTTTTTTTTTtTTTtqtq",
        "tTTTTTTTTtTTTTTTTTTTTTTTtqtq",
        "tTTTTTTTTTTTTTTTtTTTTTTTtrqr",
        ".tTTTTTtTTTTTTTTTTTTTTTTtrr.",
        "..tTTTTTTTTTTTTTTTTTTTTTt...",
        "...tttttttttttttttttttttt...",
        "............................",
    )

    /** Forest cactus (12 x 22). */
    val cactus = sprite(
        "....cccc....",
        "...cCCpCc...",
        "...cCCCCc...",
        "...cCpCCc...",
        "...cCCCCc..c",
        "c..cCCCpc.cC",
        "Cc.cCCCCc.cC",
        "CC.cCpCCc.cC",
        "pC.cCCCCc.Cp",
        "CC.cCCCCccCC",
        "CCccCCpCCCCc",
        ".cCCCCCCCcc.",
        "..cccCCCc...",
        "...cCCpCc...",
        "...cCCCCc...",
        "...cCpCCc...",
        "...cCCCCc...",
        "...cCCCpc...",
        "...cCCCCc...",
        "...cCpCCc...",
        "...cCCCCc...",
        "...cccccc...",
    )

    /** Cluster of red mushrooms (16 x 12). */
    val mushrooms = sprite(
        "....xxxxxx......",
        "..xXXuXXXXXx....",
        ".xXuuXXXXuXXx...",
        "xXXXXXXuXXXXXx..",
        "xxxxxxxxxxxxxx..",
        ".....uuuu..xxxx.",
        ".....uuuu.xXuXXx",
        ".....uuuuxXXXXuX",
        ".....uuuuxxxxxxx",
        "....uuuuuu.uuu..",
        "...uuuuuuu.uuu..",
        "..mmmmmmmmmmmmm.",
    )

    // ---------------------------------------------------------------- Bird (18 x 12)

    val birdUp = sprite(
        "..fff.............",
        "..fwwf............",
        "..fwwwf...........",
        "...fwwwf..........",
        "....fwwwf...ffff..",
        ".....fwwFfffFFFFf.",
        "..fffFFFFFFFFFWKfY",
        ".fFFFFFFFFFFFFFFYYY",
        "....fFFFFFFFFFFf..",
        "......ffFFFFFf....",
        "........fffff.....",
        "..................",
    ).let { PixelSprite(it.rows.map { r -> r.padEnd(19, '.') }) }

    val birdDown = sprite(
        "..................",
        "..................",
        "..................",
        "..................",
        "............ffff..",
        ".........fffFFFFf.",
        "..fffFFFFFFFFFWKfY",
        ".fFFFFFFFFFFFFFFYYY",
        "....fFFFwwwFFFFf..",
        "......fwwwwfFf....",
        ".....fwwwwf.......",
        "....ffff..........",
    ).let { PixelSprite(it.rows.map { r -> r.padEnd(19, '.') }) }

    // ---------------------------------------------------------------- Scenery

    val cloud = sprite(
        "........EEEE..........",
        "......EEEEEEEE........",
        "....EEEEEEEEEEE.EEE...",
        "..EEEEEEEEEEEEEEEEEEE.",
        ".EEEEEEEEEEEEEEEEEEEEE",
        "eeeeeeeeeeeeeeeeeeeeee",
    )
}
