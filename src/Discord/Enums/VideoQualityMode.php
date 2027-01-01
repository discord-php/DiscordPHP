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
 * Camera video quality modes of voice channels.
 *
 * Each case mirrors a `Channel::VIDEO_QUALITY_AUTO`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/channel#channel-object-video-quality-modes
 *
 * @since 11.0.0
 */
enum VideoQualityMode: int
{
    case Auto = 1;
    case Full = 2;
}
