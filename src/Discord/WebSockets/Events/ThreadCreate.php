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

use Discord\Enums\ChannelType;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Channel\Thread\Thread;
use Discord\WebSockets\Event;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#thread-create
 *
 * @since 7.0.0
 */
class ThreadCreate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var Thread */
        $threadPart = $this->factory->part(ChannelType::classFor($data->type ?? null, Thread::class), (array) $data, true);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Channel */
            if ($parent = yield $guild->channels->cacheGet($data->parent_id)) {
                $parent->last_message_id = $data->id;
                $parent->threads->set($data->id, $threadPart);
                /** @var ?Message */
                if ($messageSource = yield $parent->messages->cacheGet($data->id)) {
                    if ($messageSource->has_thread) {
                        $messageSource->thread = $data;
                        $parent->messages->set($messageSource->id, $messageSource);
                    }
                }
            }
        }

        return $threadPart;
    }
}
