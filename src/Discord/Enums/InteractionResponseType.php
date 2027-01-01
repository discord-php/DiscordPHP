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
 * Interaction callback (response) types.
 *
 * Each case mirrors a `Interaction::RESPONSE_TYPE_PONG`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/interactions/receiving-and-responding#interaction-response-object-interaction-callback-type
 *
 * @since 11.0.0
 */
enum InteractionResponseType: int
{
    case Pong = 1;
    case ChannelMessageWithSource = 4;
    case DeferredChannelMessageWithSource = 5;
    case DeferredUpdateMessage = 6;
    case UpdateMessage = 7;
    case ApplicationCommandAutocompleteResult = 8;
    case Modal = 9;
    case PremiumRequired = 10;
    case LaunchActivity = 12;
}
