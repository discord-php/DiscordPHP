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

use Discord\Builders\ChannelBuilder;
use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Channel\Thread\Thread;
use Discord\WebSockets\Event;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#thread-list-sync
 *
 * @since 7.0.0
 */
class ThreadListSync extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var ExCollectionInterface<Thread> $threadParts */
        $threadParts = $this->discord->getCollectionClass()::for(Thread::class);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            // Without `channel_ids` the whole guild is synced
            foreach ($data->channel_ids ?? array_unique(array_column($data->threads, 'parent_id')) as $channel_id) {
                /** @var ?Channel[] */
                $channels[$channel_id] = yield $guild->channels->cacheGet($channel_id);
            }

            foreach ($data->threads as $thread) {
                /** @var Thread $thread */
                /** @var Thread */
                $threadPart = $this->factory->part(ChannelBuilder::TYPES[$thread->type] ?? Thread::class, (array) $thread, true);
                /** @var ?Channel */
                if ($channel = $channels[$thread->parent_id] ?? null) {
                    /** @var ?Thread */
                    if ($oldThread = yield $channel->threads->cacheGet($thread->id)) {
                        $oldThread->fill((array) $thread);
                        $threadPart = $oldThread;
                    }
                    $channel->threads->set($thread->id, $threadPart);
                }
                $threadParts->pushItem($threadPart);
            }

            foreach ($data->members as $member) {
                /** @var ?Thread */
                if ($threadPart = $threadParts[$member->id] ?? null) {
                    $threadPart->members->set($member->user_id, $threadPart->members->create((array) $member + ['guild_id' => $data->guild_id], true));
                }
            }
        }

        return $threadParts;
    }
}
