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

namespace Discord\WebSockets\Events;

use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Integration\Integration;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#integration-create
 *
 * @since 7.0.0
 */
class IntegrationCreate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var Integration */
        $integrationPart = $this->factory->part(Integration::class, (array) $data, true);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            $guild->integrations->set($data->id, $integrationPart);
        }

        if (isset($data->user)) {
            $this->cacheUser($data->user);
        }

        return $integrationPart;
    }
}
