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

use Discord\Parts\WebSockets\MessageReaction;
use Discord\WebSockets\Event;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\Reaction;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Channel\Thread\Thread;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#message-reaction-remove
 *
 * @since 4.0.4
 */
class MessageReactionRemove extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var ?Guild */
        if (isset($data->guild_id) && $guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Channel */
            if (! $channel = yield $guild->channels->cacheGet($data->channel_id)) {
                /** @var Channel */
                foreach ($guild->channels as $channel) {
                    /** @var ?Thread */
                    if ($thread = yield $channel->threads->cacheGet($data->channel_id)) {
                        $channel = $thread;
                        break;
                    }
                }
            }
        } else {
            /** @var ?Channel */
            $channel = yield $this->discord->private_channels->cacheGet($data->channel_id);
        }

        $reaction = new MessageReaction($this->discord, (array) $data, true);

        /** @var ?Message */
        if (isset($channel) && $message = yield $channel->messages->cacheGet($data->message_id)) {
            /** @var Reaction */
            if ($react = yield $message->reactions->cacheGet($reaction->reaction_id)) {
                if ($data->user_id === $this->discord->id) {
                    $react->me = false;
                }

                if (--$react->count < 1) {
                    yield $message->reactions->cache->delete($reaction->reaction_id);
                } else {
                    // save new count & me
                    $message->reactions->pushItem($react);
                }
            }
        }

        return $reaction;
    }
}
