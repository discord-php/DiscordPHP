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

namespace Discord\Parts\Guild\Integration;

use Carbon\Carbon;
use Discord\Http\Exceptions\NoPermissionsException;
use Discord\Parts\Application\Application;
use Discord\Parts\Part;
use Discord\Parts\User\User;
use Discord\Repository\Guild\IntegrationRepository;
use React\Promise\PromiseInterface;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Role\Role;

use function React\Promise\reject;

/**
 * An Integration is a guild integrations for Twitch, YouTube, Bot and Apps.
 *
 * @link https://docs.discord.com/developers/resources/guild#integration-object
 * @link https://docs.discord.com/developers/events/gateway-events#interaction-create
 *
 * @since 7.0.0
 *
 * @property      string           $id                  Integration id.
 * @property      string           $name                Integration name.
 * @property      string           $type                Integration type (twitch, youtube, discord, or guild_subscription).
 * @property      bool             $enabled             Is this integration enabled?
 * @property      bool|null        $syncing             Is this integration syncing?
 * @property      string|null      $role_id             ID that this integration uses for "subscribers".
 * @property-read Role|null        $role                Role that this integration uses for "subscribers".
 * @property      bool|null        $enable_emoticons    Whether emoticons should be synced for this integration (twitch only currently).
 * @property      int|null         $expire_behavior     The behavior of expiring subscribers.
 * @property      int|null         $expire_grace_period The grace period (in days) before expiring subscribers.
 * @property      User|null        $user                User for this integration.
 * @property      Account          $account             Integration account information.
 * @property      Carbon|null      $synced_at           When this integration was last synced.
 * @property      int|null         $subscriber_count    How many subscribers this integration has.
 * @property      bool|null        $revoked             Has this integration been revoked.
 * @property      Application|null $application         The bot/OAuth2 application for discord integrations.
 * @property      array|null       $scopes              The scopes the application has been authorized for.
 *
 * @property      string|null $guild_id
 * @property-read Guild|null  $guild
 */
class Integration extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'name',
        'type',
        'enabled',
        'syncing',
        'role_id',
        'enable_emoticons',
        'expire_behavior',
        'expire_grace_period',
        'user',
        'account',
        'synced_at',
        'subscriber_count',
        'revoked',
        'application',
        'scopes',

        // events
        'guild_id',
    ];

    /**
     * Gets the user that created the integration.
     *
     * @return User|null
     */
    protected function getUserAttribute(): ?User
    {
        if (! isset($this->attributes['user'])) {
            return null;
        }

        if ($user = $this->discord->users->get('id', $this->attributes['user']->id)) {
            return $user;
        }

        return $this->attributePartHelper('user', User::class);
    }

    /**
     * Returns the account attribute.
     *
     * @return Account The account attribute.
     */
    protected function getAccountAttribute(): Account
    {
        return $this->attributePartHelper('account', Account::class);
    }

    /**
     * Returns the synced_at attribute.
     *
     * @return Carbon|null The synced_at attribute.
     *
     * @throws \Exception
     */
    protected function getSyncedAtAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('synced_at');
    }

    /**
     * Returns the application attribute.
     *
     * @todo return correct Application structure https://docs.discord.com/developers/resources/guild#integration-application-object
     *
     * @return Application|null
     */
    protected function getApplicationAttribute(): ?Application
    {
        if (! isset($this->attributes['application'])) {
            return null;
        }

        $botApplication = $this->discord->application;

        if ($this->attributes['application']->id === $botApplication->id) {
            return $botApplication;
        }

        return $this->attributePartHelper('application', Application::class);
    }

    /**
     * Returns the guild attribute of the integration.
     *
     * @return Guild|null
     */
    protected function getGuildAttribute(): ?Guild
    {
        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Returns the "subscribers" role that this integration used only if guild is cached.
     *
     * @return Role|null
     */
    protected function getRoleAttribute(): ?Role
    {
        if ($guild = $this->guild) {
            return $guild->roles->get('id', $this->attributes['role_id']);
        }

        return null;
    }

    /**
     * Gets the originating repository of the part.
     *
     * @since 10.42.0
     *
     * @throws \Exception If the part does not have an originating repository.
     *
     * @return IntegrationRepository|null The repository, or null if required part data is missing.
     */
    #[\Override]
    public function getRepository(): IntegrationRepository|null
    {
        if (! isset($this->attributes['guild_id'])) {
            return null;
        }

        /** @var Guild $guild */
        $guild = $this->guild ?? $this->factory->part(Guild::class, ['id' => $this->attributes['guild_id']], true);

        return $guild->integrations;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function save(?string $reason = null): PromiseInterface
    {
        if (isset($this->attributes['guild_id'])) {
            return $this->getRepository()->save($this, $reason);
        }

        return parent::save($reason);
    }

    /**
     * Syncs an integration for the guild.
     *
     * Fires Guild Integrations Update and Integration Update Gateway events.
     *
     * @link https://docs.discord.com/developers/resources/guild#sync-guild-integration
     *
     * @since 10.46.0
     *
     * @throws NoPermissionsException If the bot does not have the `MANAGE_GUILD` permissions.
     *
     * @return PromiseInterface<Integration>
     */
    public function sync(): PromiseInterface
    {
        if (! isset($this->attributes['guild_id'])) {
            return reject(new \Exception('Integration does not belong to a guild.'));
        }

        /** @var Guild $guild */
        $guild = $this->guild ?? $this->factory->part(Guild::class, ['id' => $this->attributes['guild_id']], true);

        if ($botperms = $guild->getBotPermissions()) {
            if (! $botperms->manageGuild) {
                return reject(new NoPermissionsException('The bot requires the MANAGE_GUILD permission to sync this integration.'));
            }
        }

        return $guild->integrations->sync($this->id)->then(function ($response) {
            $this->fill((array) $response);

            return $this;
        });
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRepositoryAttributes(): array
    {
        return [
            'guild_id' => $this->guild_id,
            'integration_id' => $this->id,
        ];
    }
}
