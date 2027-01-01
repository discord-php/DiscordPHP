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

namespace Discord\Repository;

use Discord\Http\Endpoint;
use Discord\Parts\Guild\Emoji;
use React\Promise\PromiseInterface;

use function React\Promise\resolve;

/**
 * Contains emojis of an application.
 *
 * @see Emoji
 * @see \Discord\Parts\User\Client
 *
 * @since 10.0.0
 *
 * @method Emoji|null get(string $discrim, $key)
 * @method Emoji|null pull(string|int $key, $default = null)
 * @method Emoji|null first()
 * @method Emoji|null last()
 * @method Emoji|null find(callable $callback)
 */
class EmojiRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'all' => Endpoint::APPLICATION_EMOJIS,
        'get' => Endpoint::APPLICATION_EMOJI,
        'create' => Endpoint::APPLICATION_EMOJIS,
        'delete' => Endpoint::APPLICATION_EMOJI,
        'update' => Endpoint::APPLICATION_EMOJI,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = Emoji::class;

    /**
     * @inheritDoc
     */
    public function __construct($discord, array $vars = [])
    {
        $vars['application_id'] = $discord->application->id;

        parent::__construct($discord, $vars);
    }

    /**
     * @param object $response
     *
     * @return PromiseInterface<static>
     */
    #[\Override]
    protected function cacheFreshen($response): PromiseInterface
    {
        foreach ($response as $value) {
            foreach ($value as $value) {
                $value = array_merge($this->vars, (array) $value);
                $part = $this->factory->part($this->class, $value, true);
                $items[$part->{$this->discrim}] = $part;
            }
        }

        if (empty($items)) {
            return resolve($this);
        }

        return $this->cache->setMultiple($items)->then(fn ($success) => $this);
    }
}
