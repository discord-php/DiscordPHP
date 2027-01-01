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

namespace Discord\Parts\Interactions\Request;

use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Channel\Message\Component;

/**
 * Represents the data associated with an interaction.
 *
 * @link https://docs.discord.com/developers/interactions/receiving-and-responding#interaction-object-modal-submit-data-structure
 *
 * @since 10.19.0
 *
 * @property string                                       $custom_id  Custom ID the component was created for.
 * @property ExCollectionInterface<Component>|Component[] $components Values submitted by the user.
 * @property Resolved|null                                $resolved   Resolved entities from selected options.
 *
 * @phpstan-property ExCollectionInterface<Component> $components
 */
class ModalSubmitData extends InteractionData
{
    #[\Override]
    protected $fillable = [
        'custom_id',
        'components',
        'resolved',
    ];
}
