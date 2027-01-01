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
use Discord\Parts\Channel\Message\Message;
use Discord\Repository\AbstractRepository;

/**
 * Contains messages sent to a channel.
 *
 * @see Message
 * @see \Discord\Parts\Channel\Channel
 *
 * @since 4.0.0
 *
 * @method Message|null get(string $discrim, $key)
 * @method Message|null pull(string|int $key, $default = null)
 * @method Message|null first()
 * @method Message|null last()
 * @method Message|null find(callable $callback)
 *
 * @method Message|null freshen(array $queryparams = []) Messages returned are in order from newest to oldest.
 */
class MessageRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'get' => Endpoint::CHANNEL_MESSAGE,
        'update' => Endpoint::CHANNEL_MESSAGE,
        'delete' => Endpoint::CHANNEL_MESSAGE,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = Message::class;

    /**
     * @inheritDoc
     */
    public function __construct($discord, array $vars = [])
    {
        unset($vars['thread_id']); // For thread
        parent::__construct($discord, $vars);
    }
}
