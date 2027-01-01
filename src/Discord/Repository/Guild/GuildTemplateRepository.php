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

namespace Discord\Repository\Guild;

use Discord\Http\Endpoint;
use Discord\Parts\Guild\GuildTemplate;
use Discord\Repository\AbstractRepository;
use React\Promise\PromiseInterface;

/**
 * Contains guild templates of a guild.
 *
 * @see GuildTemplate
 * @see \Discord\Parts\Guild\Guild
 *
 * @since 7.0.0
 *
 * @method GuildTemplate|null get(string $discrim, $key)
 * @method GuildTemplate|null pull(string|int $key, $default = null)
 * @method GuildTemplate|null first()
 * @method GuildTemplate|null last()
 * @method GuildTemplate|null find(callable $callback)
 */
class GuildTemplateRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $discrim = 'code';

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'all' => Endpoint::GUILD_TEMPLATES,
        'get' => Endpoint::GUILDS_TEMPLATE,
        'create' => Endpoint::GUILD_TEMPLATES,
        'update' => Endpoint::GUILD_TEMPLATE,
        'delete' => Endpoint::GUILD_TEMPLATE,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = GuildTemplate::class;

    /**
     * Syncs the template to the guild's current state. Requires the MANAGE_GUILD permission.
     *
     * @link https://docs.discord.com/developers/resources/guild-template#sync-guild-template
     *
     * @param string $template_code The guild template code.
     *
     * @return PromiseInterface<GuildTemplate>
     *
     * @since 10.40.0
     */
    public function sync(string $template_code): PromiseInterface
    {
        return $this->http->put(Endpoint::bind(Endpoint::GUILD_TEMPLATE, $this->vars['guild_id'], $template_code))->then(
            fn ($guild_template) => $this->cache->get($template_code)->then(function ($guildTemplate) use ($guild_template, $template_code) {
                if ($guildTemplate === null) {
                    $guildTemplate = $this->factory->part(GuildTemplate::class, (array) $guild_template, true);
                } else {
                    $guildTemplate->fill($guild_template);
                }

                return $this->cache->set($template_code, $guildTemplate)->then(fn ($success) => $guildTemplate);
            })
        );
    }
}
