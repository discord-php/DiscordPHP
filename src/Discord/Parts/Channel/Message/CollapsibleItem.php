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
use Discord\Parts\Part;

/**
 * An item in a collapsible component.
 *
 * @link https://docs.discord.com/developers/components/reference#collapsible-item-structure
 *
 * @since 10.74.0
 *
 * @property string                                       $label       The item's title.
 * @property string|null                                  $description An optional description for the item.
 * @property bool|null                                    $expanded    Whether the item is expanded by default; defaults to false.
 * @property ExCollectionInterface<Component>|Component[] $components  Components shown when the item is expanded.
 *
 * @phpstan-property ExCollectionInterface<Component> $components
 */
class CollapsibleItem extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'label',
        'description',
        'expanded',
        'components',
    ];

    /**
     * Gets the components shown when the item is expanded.
     *
     * @return ExCollectionInterface<Component>|Component[]
     */
    protected function getComponentsAttribute(): ExCollectionInterface
    {
        return $this->attributeTypedCollectionHelper(Component::class, 'components');
    }
}
