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

namespace Discord\Repository\Channel;

use Discord\Http\Endpoint;
use Discord\Parts\Channel\Message\Poll\PollAnswer;
use Discord\Repository\AbstractRepository;

/**
 * Contains poll answers on a poll in a message.
 *
 * @see PollAnswer
 * @see \Discord\Parts\Channel\Message\Poll\Poll
 * @see \Discord\Parts\Channel\Message\Message
 *
 * @since 10.0.0
 *
 * @method PollAnswer|null get(string $discrim, $key)
 * @method PollAnswer|null pull(string|int $key, $default = null)
 * @method PollAnswer|null first()
 * @method PollAnswer|null last()
 * @method PollAnswer|null find(callable $callback)
 */
class PollAnswerRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $discrim = 'answer_id';

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'get' => Endpoint::MESSAGE_POLL_ANSWER,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = PollAnswer::class;
}
