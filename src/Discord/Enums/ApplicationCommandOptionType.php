<?php

declare(strict_types=1);

/*
 * This file is a part of the DiscordPHP project.
 *
 * Copyright (c) 2015-2022 David Cole <david.cole1340@gmail.com>
 * Copyright (c) 2020-present Valithor Obsidion <valithor@discordphp.org>
 *
 * This file is subject to the MIT license that is bundled
 * with this source code in the LICENSE.md file.
 */

namespace Discord\Enums;

/**
 * Application command option types.
 *
 * Each case mirrors a `Option::SUB_COMMAND`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/interactions/application-commands#application-command-object-application-command-option-type
 *
 * @since 11.0.0
 */
enum ApplicationCommandOptionType: int
{
    case SubCommand = 1;
    case SubCommandGroup = 2;
    case String = 3;
    case Integer = 4;
    case Boolean = 5;
    case User = 6;
    case Channel = 7;
    case Role = 8;
    case Mentionable = 9;
    case Number = 10;
    case Attachment = 11;
}
