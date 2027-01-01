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
 * Contains messages sent to a channel from the webhook.
 *
 * @see Message
 * @see \Discord\Parts\Channel\Channel
 * @see \Discord\Parts\Webhook\Webhook
 *
 * @since 7.2.0
 *
 * @method Message|null get(string $discrim, $key)
 * @method Message|null pull(string|int $key, $default = null)
 * @method Message|null first()
 * @method Message|null last()
 * @method Message|null find(callable $callback)
 */
class WebhookMessageRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'get' => Endpoint::WEBHOOK_MESSAGE,
        'update' => Endpoint::WEBHOOK_MESSAGE,
        'delete' => Endpoint::WEBHOOK_MESSAGE,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = Message::class;
}
