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
 * Webhook types.
 *
 * Each case mirrors a `Webhook::TYPE_INCOMING`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/webhook#webhook-object-webhook-types
 *
 * @since 11.0.0
 */
enum WebhookType: int
{
    case Incoming = 1;
    case ChannelFollower = 2;
    case Application = 3;
}
