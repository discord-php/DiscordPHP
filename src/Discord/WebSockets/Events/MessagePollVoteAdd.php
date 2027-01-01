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

use Discord\Parts\Channel\Message\Poll\PollAnswer;
use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#message-poll-vote-add-message-poll-vote-add-fields
 *
 * @since 10.0.0
 */
class MessagePollVoteAdd extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        // A vote names an answer of the poll, but is not one: the cached poll keeps its answers as they are.
        $answer = new PollAnswer($this->discord, (array) $data, true);

        /** @var ?Guild */
        if (isset($data->guild_id, $data->member) && $guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            $this->cacheMember($guild->members, (array) $data->member);
            $this->cacheUser($data->member->user);
        }

        return $answer;
    }
}
