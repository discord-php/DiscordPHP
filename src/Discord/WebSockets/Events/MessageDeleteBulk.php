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

/**
 * @link https://docs.discord.com/developers/events/gateway-events#message-delete-bulk
 *
 * @since 4.0.0
 */
class MessageDeleteBulk extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var ExCollectionInterface $resolved */
        $resolved = new ($this->discord->getCollectionClass());

        foreach ($data->ids as $id) {
            $event = new MessageDelete($this->discord);
            $resolved->pushItem(yield from $event->handle((object) ['id' => $id, 'channel_id' => $data->channel_id, 'guild_id' => $data->guild_id]));
        }

        return $resolved;
    }
}
