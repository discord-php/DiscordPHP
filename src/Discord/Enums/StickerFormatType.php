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
 * Sticker format types.
 *
 * Each case mirrors a `Sticker::FORMAT_TYPE_PNG`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/sticker#sticker-object-sticker-format-types
 *
 * @since 11.0.0
 */
enum StickerFormatType: int
{
    case Png = 1;
    case Apng = 2;
    case Lottie = 3;
    case Gif = 4;
}
