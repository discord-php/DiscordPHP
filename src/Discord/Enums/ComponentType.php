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
 * Message and modal component types.
 *
 * Each case mirrors a `ComponentObject::TYPE_ACTION_ROW`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/components/reference#component-object-component-types
 *
 * @since 11.0.0
 */
enum ComponentType: int
{
    case ActionRow = 1;
    case Button = 2;
    case StringSelect = 3;
    case TextInput = 4;
    case UserSelect = 5;
    case RoleSelect = 6;
    case MentionableSelect = 7;
    case ChannelSelect = 8;
    case Section = 9;
    case TextDisplay = 10;
    case Thumbnail = 11;
    case MediaGallery = 12;
    case File = 13;
    case Separator = 14;
    case ContentInventoryEntry = 16;
    case Container = 17;
    case Label = 18;
    case FileUpload = 19;
    case CheckpointCard = 20;
    case RadioGroup = 21;
    case CheckboxGroup = 22;
    case Checkbox = 23;
    case Collapsible = 24;
    case OverflowMenu = 25;
    case MenuActionItem = 26;
    case ColorPicker = 28;
    case SectionV2 = 29;

    /**
     * The inbound component part class for this type, taken from `Component::TYPES` (the generic `Component` when Discord sends a type without a dedicated part).
     *
     * @return class-string<\Discord\Parts\Channel\Message\Component>
     */
    public function partClass(): string
    {
        return \Discord\Parts\Channel\Message\Component::TYPES[$this->value] ?? \Discord\Parts\Channel\Message\Component::class;
    }

    /**
     * The outbound builder class for this type, taken from `ComponentObject::TYPES`, or null when there is none.
     *
     * @return class-string<\Discord\Builders\Components\ComponentObject>|null
     */
    public function builderClass(): ?string
    {
        return \Discord\Builders\Components\ComponentObject::TYPES[$this->value] ?? null;
    }

    /**
     * Resolves a raw discriminator (or case) to an inbound part class, falling back to `Component` for unknown values.
     *
     * @return class-string<\Discord\Parts\Channel\Message\Component>
     */
    public static function classFor(int|self|null $type): string
    {
        return ($type instanceof self ? $type : self::tryFrom($type ?? -1))?->partClass() ?? \Discord\Parts\Channel\Message\Component::class;
    }
}
