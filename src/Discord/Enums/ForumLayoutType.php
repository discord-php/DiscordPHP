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
 * Default layout of forum channel posts.
 *
 * Each case mirrors a `Channel::FORUM_LAYOUT_NOT_SET`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/channel#channel-object-forum-layout-types
 *
 * @since 11.0.0
 */
enum ForumLayoutType: int
{
    case NotSet = 0;
    case ListView = 1;
    case GalleryView = 2;
}
