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
 * Discord channel types.
 *
 * Each case mirrors a `Channel::TYPE_GUILD_TEXT`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/channel#channel-object-channel-types
 *
 * @since 11.0.0
 */
enum ChannelType: int
{
    case GuildText = 0;
    case Dm = 1;
    case GuildVoice = 2;
    case GroupDm = 3;
    case GuildCategory = 4;
    case GuildAnnouncement = 5;
    case AnnouncementThread = 10;
    case PublicThread = 11;
    case PrivateThread = 12;
    case GuildStageVoice = 13;
    case GuildDirectory = 14;
    case GuildForum = 15;
    case GuildMedia = 16;

    /**
     * The concrete channel or thread part class for this type, taken from `Channel::TYPES`.
     *
     * @return class-string<\Discord\Parts\Channel\Channel|\Discord\Parts\Channel\Thread\Thread>
     */
    public function partClass(): string
    {
        return \Discord\Parts\Channel\Channel::TYPES[$this->value];
    }

    /**
     * Resolves a raw discriminator (or case) to a part class, falling back to `$default` for unknown values.
     *
     * @param int|self|null $type
     * @param class-string  $default
     *
     * @return class-string
     */
    public static function classFor(int|self|null $type, string $default = \Discord\Parts\Channel\Channel::class): string
    {
        return ($type instanceof self ? $type : self::tryFrom($type ?? -1))?->partClass() ?? $default;
    }

    /** Whether this type is a thread. */
    public function isThread(): bool
    {
        return match ($this) {
            self::AnnouncementThread, self::PublicThread, self::PrivateThread => true,
            default => false,
        };
    }

    /** Whether this type is a voice-capable channel. */
    public function isVoice(): bool
    {
        return match ($this) {
            self::GuildVoice, self::GuildStageVoice => true,
            default => false,
        };
    }

    /** Whether this type is a private (DM or group DM) channel. */
    public function isPrivate(): bool
    {
        return match ($this) {
            self::Dm, self::GroupDm => true,
            default => false,
        };
    }
}
