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
 * @link https://docs.discord.com/developers/events/gateway-events#message-reaction-add
 *
 * @since 4.0.4
 */
class MessageReactionAdd extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        $guild = null;

        /** @var ?Guild */
        if (isset($data->guild_id) && $guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Channel $channel */
            if (! $channel = yield $guild->channels->cacheGet($data->channel_id)) {
                /** @var Channel $channel */
                foreach ($guild->channels as $channel) {
                    /** @var ?Thread */
                    if ($thread = yield $channel->threads->cacheGet($data->channel_id)) {
                        $channel = $thread;
                        break;
                    }
                }
            }
        } else {
            /** @var ?Channel $channel*/
            $channel = yield $this->discord->private_channels->cacheGet($data->channel_id);
        }
        /** @var ?Channel $channel */
        $reaction = new MessageReaction($this->discord, (array) $data, true);

        if (isset($channel) && $message = yield $channel->messages->cacheGet($data->message_id)) {
            /** @var Message $message */
            $me = $data->user_id === $this->discord->id;

            /** @var ?Reaction */
            if ($react = yield $message->reactions->cacheGet($reaction->reaction_id)) {
                ++$react->count;
                if ($me) {
                    $react->me = true;
                }
            } else { // New reaction added
                /** @var Reaction */
                $react = $message->reactions->create([
                    'count' => 1,
                    'me' => $me,
                    'emoji' => $data->emoji,
                ], true);
            }

            $message->reactions->pushItem($react);
        }

        if (isset($data->member) && $guild) {
            $this->cacheMember($guild->members, (array) $data->member);
            $this->cacheUser($data->member->user);
        }

        return $reaction;
    }
}
