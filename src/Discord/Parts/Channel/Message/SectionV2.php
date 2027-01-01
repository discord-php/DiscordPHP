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

namespace Discord\Parts\Channel\Message;

use Discord\Enums\ComponentType;
use Discord\Helpers\ExCollectionInterface;

/**
 * A Section v2 displays one to three text components with an optional leading thumbnail
 * and an optional trailing thumbnail, button, or overflow menu.
 *
 * @link https://docs.discord.com/developers/components/reference#section
 *
 * @since 10.78.0
 *
 * @property int                                              $type               29 for section v2 component.
 * @property int|null                                         $id                 Optional identifier for component.
 * @property ExCollectionInterface<TextDisplay>|TextDisplay[] $components         One to three text components.
 * @property Thumbnail|null                                   $leading_accessory  A thumbnail shown before the text.
 * @property Thumbnail|Button|OverflowMenu|null               $trailing_accessory A thumbnail, button, or overflow menu shown after the text.
 *
 * @phpstan-property ExCollectionInterface<TextDisplay> $components
 */
class SectionV2 extends Layout
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'id',
        'components',
        'leading_accessory',
        'trailing_accessory',
    ];

    /** @return Thumbnail|null */
    protected function getLeadingAccessoryAttribute(): ?Component
    {
        return $this->accessoryPart('leading_accessory');
    }

    /** @return Thumbnail|Button|OverflowMenu|null */
    protected function getTrailingAccessoryAttribute(): ?Component
    {
        return $this->accessoryPart('trailing_accessory');
    }

    /**
     * Hydrates an accessory into its typed component part.
     *
     * @param string $key Attribute name.
     *
     * @return Component|null
     */
    protected function accessoryPart(string $key): ?Component
    {
        $accessory = $this->attributes[$key] ?? null;

        if ($accessory === null || $accessory instanceof Component) {
            return $accessory;
        }

        $type = ((array) $accessory)['type'] ?? 0;

        return $this->attributePartHelper($key, ComponentType::classFor($type ?? null));
    }
}
