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
 * Application command types.
 *
 * Each case mirrors a `Command::CHAT_INPUT`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/interactions/application-commands#application-command-object-application-command-types
 *
 * @since 11.0.0
 */
enum ApplicationCommandType: int
{
    case ChatInput = 1;
    case User = 2;
    case Message = 3;
    case PrimaryEntryPoint = 4;
}
