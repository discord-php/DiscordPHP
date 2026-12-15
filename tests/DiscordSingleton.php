<?php

/*
 * This file is a part of the DiscordPHP project.
 *
 * Copyright (c) 2015-2022 David Cole <david.cole1340@gmail.com>
 * Copyright (c) 2020-present Valithor Obsidion <valithor@discordphp.org>
 *
 * This file is subject to the MIT license that is bundled
 * with this source code in the LICENSE.md file.
 */

use Discord\Discord;

/**
 * The client wait() runs its callbacks on. It never connects: the suite is offline, and tests answer
 * requests with getMockHttpDriver() instead of reaching Discord.
 */
class DiscordSingleton
{
    private static ?Discord $discord = null;

    public static function get(): Discord
    {
        return self::$discord ??= getMockDiscord();
    }
}
