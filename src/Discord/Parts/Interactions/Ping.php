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

namespace Discord\Parts\Interactions;

use Discord\Parts\Interactions\Request\InteractionData;

/**
 * @since 10.19.0
 *
 * @property null $data Data associated with the interaction.
 */
class Ping extends Interaction
{
    /**
     * Type of the interaction.
     *
     * @var int
     */
    protected $type = Interaction::TYPE_PING;

    /**
     * Returns the data associated with the interaction: a ping has none.
     */
    #[\Override]
    protected function getDataAttribute(): ?InteractionData
    {
        return null;
    }
}
