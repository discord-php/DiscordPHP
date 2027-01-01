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
 * Interaction types.
 *
 * Each case mirrors a `Interaction::TYPE_PING`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/interactions/receiving-and-responding#interaction-object-interaction-type
 *
 * @since 11.0.0
 */
enum InteractionType: int
{
    case Ping = 1;
    case ApplicationCommand = 2;
    case MessageComponent = 3;
    case ApplicationCommandAutocomplete = 4;
    case ModalSubmit = 5;

    /**
     * The concrete interaction part class for this type, taken from `Interaction::TYPES`.
     *
     * @return class-string<\Discord\Parts\Interactions\Interaction>
     */
    public function partClass(): string
    {
        return \Discord\Parts\Interactions\Interaction::TYPES[$this->value];
    }

    /**
     * Resolves a raw discriminator (or case) to a part class, falling back to `Interaction` for unknown values.
     *
     * @return class-string<\Discord\Parts\Interactions\Interaction>
     */
    public static function classFor(int|self|null $type): string
    {
        return ($type instanceof self ? $type : self::tryFrom($type ?? -1))?->partClass() ?? \Discord\Parts\Interactions\Interaction::class;
    }
}
