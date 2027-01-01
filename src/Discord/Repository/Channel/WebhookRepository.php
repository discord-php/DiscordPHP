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
use Discord\Parts\Webhook\Webhook;
use Discord\Repository\AbstractRepository;

/**
 * Contains webhooks for a channel.
 *
 * @see Webhook
 *
 * @since 5.0.0
 *
 * @method Webhook|null get(string $discrim, $key)
 * @method Webhook|null pull(string|int $key, $default = null)
 * @method Webhook|null first()
 * @method Webhook|null last()
 * @method Webhook|null find(callable $callback)
 */
class WebhookRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'all' => Endpoint::CHANNEL_WEBHOOKS,
        'create' => Endpoint::CHANNEL_WEBHOOKS,
        'get' => Endpoint::WEBHOOK,
        'delete' => Endpoint::WEBHOOK,
        'update' => Endpoint::WEBHOOK,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = Webhook::class;
}
