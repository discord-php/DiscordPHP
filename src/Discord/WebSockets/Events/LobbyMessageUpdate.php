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

use Discord\Parts\Lobby\Message;
use Discord\WebSockets\Event;

/**
 * Received as a webhook event, through {@see \Discord\WebhookEvents\WebhookEventReceiver}.
 *
 * Discord clears a message's moderation metadata when its content is edited, so this is the cue to moderate it again.
 * Lobby messages are not cached, so there is no old message.
 *
 * @link https://docs.discord.com/developers/events/webhook-events#lobby-message-update
 *
 * @see \Discord\Parts\Lobby\Message
 *
 * @since 10.59.0
 */
class LobbyMessageUpdate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        if (isset($data->author)) {
            $this->cacheUser($data->author);
        }

        return $this->factory->part(Message::class, (array) $data, true);
    }
}
