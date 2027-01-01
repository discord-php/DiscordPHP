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

use Discord\Helpers\ExCollectionInterface;

/**
 * A Collapsible is a layout component that expands or collapses to show or hide its child components.
 *
 * Collapsibles are only available in messages.
 *
 * @link https://docs.discord.com/developers/components/reference#collapsible
 *
 * @since 10.74.0
 *
 * @property int                                                      $type  24 for a collapsible component.
 * @property string|null                                              $id    Optional identifier for component.
 * @property ExCollectionInterface<CollapsibleItem>|CollapsibleItem[] $items Items displayed in the collapsible; 1-10.
 *
 * @phpstan-property ExCollectionInterface<CollapsibleItem> $items
 */
class Collapsible extends Layout
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'id',
        'items',
    ];

    /** @return ExCollectionInterface<CollapsibleItem>|CollapsibleItem[] */
    protected function getItemsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('items', CollapsibleItem::class);
    }
}
