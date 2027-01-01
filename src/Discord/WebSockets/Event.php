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

namespace Discord\WebSockets;

use Discord\Discord;
use Discord\Factory\Factory;
use Discord\Http\Http;
use Discord\Parts\User\User;
use Discord\Repository\Guild\MemberRepository;
use Evenement\EventEmitterTrait;

/**
 * Contains constants for WebSocket events as well as handlers for the events.
 *
 * @since 2.1.3
 */
abstract class Event
{
    use EventEmitterTrait;

    // General
    /** Not to be confused with 'ready' */
    public const string READY = 'READY';
    public const string RESUMED = 'RESUMED';
    public const string PRESENCE_UPDATE = 'PRESENCE_UPDATE';
    public const string PRESENCES_REPLACE = 'PRESENCES_REPLACE';
    public const string TYPING_START = 'TYPING_START';
    public const string USER_SETTINGS_UPDATE = 'USER_SETTINGS_UPDATE';
    public const string GUILD_MEMBERS_CHUNK = 'GUILD_MEMBERS_CHUNK';
    public const string INTERACTION_CREATE = 'INTERACTION_CREATE';
    public const string USER_UPDATE = 'USER_UPDATE';
    /** Sent when a request over the gateway, such as Request Guild Members, is rate limited. @since 10.60.0 */
    public const string RATE_LIMITED = 'RATE_LIMITED';

    // Guild
    public const string GUILD_CREATE = 'GUILD_CREATE';
    public const string GUILD_DELETE = 'GUILD_DELETE';
    public const string GUILD_UPDATE = 'GUILD_UPDATE';

    public const string GUILD_BAN_ADD = 'GUILD_BAN_ADD';
    public const string GUILD_BAN_REMOVE = 'GUILD_BAN_REMOVE';

    public const string GUILD_EMOJIS_UPDATE = 'GUILD_EMOJIS_UPDATE';
    public const string GUILD_STICKERS_UPDATE = 'GUILD_STICKERS_UPDATE';

    public const string GUILD_MEMBER_ADD = 'GUILD_MEMBER_ADD';
    public const string GUILD_MEMBER_REMOVE = 'GUILD_MEMBER_REMOVE';
    public const string GUILD_MEMBER_UPDATE = 'GUILD_MEMBER_UPDATE';

    public const string GUILD_ROLE_CREATE = 'GUILD_ROLE_CREATE';
    public const string GUILD_ROLE_UPDATE = 'GUILD_ROLE_UPDATE';
    public const string GUILD_ROLE_DELETE = 'GUILD_ROLE_DELETE';

    public const string GUILD_SCHEDULED_EVENT_CREATE = 'GUILD_SCHEDULED_EVENT_CREATE';
    public const string GUILD_SCHEDULED_EVENT_UPDATE = 'GUILD_SCHEDULED_EVENT_UPDATE';
    public const string GUILD_SCHEDULED_EVENT_DELETE = 'GUILD_SCHEDULED_EVENT_DELETE';
    public const string GUILD_SCHEDULED_EVENT_USER_ADD = 'GUILD_SCHEDULED_EVENT_USER_ADD';
    public const string GUILD_SCHEDULED_EVENT_USER_REMOVE = 'GUILD_SCHEDULED_EVENT_USER_REMOVE';

    public const string GUILD_SCHEDULED_EVENT_EXCEPTION_CREATE = 'GUILD_SCHEDULED_EVENT_EXCEPTION_CREATE';
    public const string GUILD_SCHEDULED_EVENT_EXCEPTION_UPDATE = 'GUILD_SCHEDULED_EVENT_EXCEPTION_UPDATE';
    public const string GUILD_SCHEDULED_EVENT_EXCEPTION_DELETE = 'GUILD_SCHEDULED_EVENT_EXCEPTION_DELETE';

    public const string GUILD_INTEGRATIONS_UPDATE = 'GUILD_INTEGRATIONS_UPDATE';
    public const string GUILD_JOIN_REQUEST_CREATE = 'GUILD_JOIN_REQUEST_CREATE';
    public const string GUILD_JOIN_REQUEST_UPDATE = 'GUILD_JOIN_REQUEST_UPDATE';
    public const string GUILD_JOIN_REQUEST_DELETE = 'GUILD_JOIN_REQUEST_DELETE';
    public const string INTEGRATION_CREATE = 'INTEGRATION_CREATE';
    public const string INTEGRATION_UPDATE = 'INTEGRATION_UPDATE';
    public const string INTEGRATION_DELETE = 'INTEGRATION_DELETE';
    public const string WEBHOOKS_UPDATE = 'WEBHOOKS_UPDATE';
    public const string APPLICATION_COMMAND_PERMISSIONS_UPDATE = 'APPLICATION_COMMAND_PERMISSIONS_UPDATE';

    public const string INVITE_CREATE = 'INVITE_CREATE';
    public const string INVITE_DELETE = 'INVITE_DELETE';

    public const string AUTO_MODERATION_RULE_CREATE = 'AUTO_MODERATION_RULE_CREATE';
    public const string AUTO_MODERATION_RULE_UPDATE = 'AUTO_MODERATION_RULE_UPDATE';
    public const string AUTO_MODERATION_RULE_DELETE = 'AUTO_MODERATION_RULE_DELETE';
    public const string AUTO_MODERATION_ACTION_EXECUTION = 'AUTO_MODERATION_ACTION_EXECUTION';

    public const string GUILD_AUDIT_LOG_ENTRY_CREATE = 'GUILD_AUDIT_LOG_ENTRY_CREATE';

    public const string GUILD_SOUNDBOARD_SOUND_CREATE = 'GUILD_SOUNDBOARD_SOUND_CREATE';
    public const string GUILD_SOUNDBOARD_SOUND_UPDATE = 'GUILD_SOUNDBOARD_SOUND_UPDATE';
    public const string GUILD_SOUNDBOARD_SOUND_DELETE = 'GUILD_SOUNDBOARD_SOUND_DELETE';
    public const string GUILD_SOUNDBOARD_SOUNDS_UPDATE = 'GUILD_SOUNDBOARD_SOUNDS_UPDATE';
    public const string SOUNDBOARD_SOUNDS = 'SOUNDBOARD_SOUNDS';

    // Channel
    public const string CHANNEL_CREATE = 'CHANNEL_CREATE';
    public const string CHANNEL_DELETE = 'CHANNEL_DELETE';
    public const string CHANNEL_UPDATE = 'CHANNEL_UPDATE';
    public const string CHANNEL_PINS_UPDATE = 'CHANNEL_PINS_UPDATE';

    // Threads
    public const string THREAD_CREATE = 'THREAD_CREATE';
    public const string THREAD_UPDATE = 'THREAD_UPDATE';
    public const string THREAD_DELETE = 'THREAD_DELETE';
    public const string THREAD_LIST_SYNC = 'THREAD_LIST_SYNC';
    public const string THREAD_MEMBER_UPDATE = 'THREAD_MEMBER_UPDATE';
    public const string THREAD_MEMBERS_UPDATE = 'THREAD_MEMBERS_UPDATE';

    // Voice
    public const string VOICE_STATE_UPDATE = 'VOICE_STATE_UPDATE';
    public const string VOICE_SERVER_UPDATE = 'VOICE_SERVER_UPDATE';
    /** Sent when someone sends an emoji reaction or a soundboard sound in a voice channel the bot is in. @since 10.60.0 */
    public const string VOICE_CHANNEL_EFFECT_SEND = 'VOICE_CHANNEL_EFFECT_SEND';
    /** Sent in response to Request Channel Info (ephemeral channel data). */
    public const string CHANNEL_INFO = 'CHANNEL_INFO';
    /** Sent when the voice channel status changes. */
    public const string VOICE_CHANNEL_STATUS_UPDATE = 'VOICE_CHANNEL_STATUS_UPDATE';
    /** Sent when the voice channel start time changes. */
    public const string VOICE_CHANNEL_START_TIME_UPDATE = 'VOICE_CHANNEL_START_TIME_UPDATE';

    // Stage Instance
    public const string STAGE_INSTANCE_CREATE = 'STAGE_INSTANCE_CREATE';
    public const string STAGE_INSTANCE_UPDATE = 'STAGE_INSTANCE_UPDATE';
    public const string STAGE_INSTANCE_DELETE = 'STAGE_INSTANCE_DELETE';

    // Messages
    public const string MESSAGE_CREATE = 'MESSAGE_CREATE';
    public const string MESSAGE_DELETE = 'MESSAGE_DELETE';
    public const string MESSAGE_UPDATE = 'MESSAGE_UPDATE';
    public const string MESSAGE_DELETE_BULK = 'MESSAGE_DELETE_BULK';
    public const string MESSAGE_REACTION_ADD = 'MESSAGE_REACTION_ADD';
    public const string MESSAGE_REACTION_REMOVE = 'MESSAGE_REACTION_REMOVE';
    public const string MESSAGE_REACTION_REMOVE_ALL = 'MESSAGE_REACTION_REMOVE_ALL';
    public const string MESSAGE_REACTION_REMOVE_EMOJI = 'MESSAGE_REACTION_REMOVE_EMOJI';
    public const string MESSAGE_POLL_VOTE_ADD = 'MESSAGE_POLL_VOTE_ADD';
    public const string MESSAGE_POLL_VOTE_REMOVE = 'MESSAGE_POLL_VOTE_REMOVE';

    // Entitlements
    public const string ENTITLEMENT_CREATE = 'ENTITLEMENT_CREATE';
    public const string ENTITLEMENT_UPDATE = 'ENTITLEMENT_UPDATE';
    public const string ENTITLEMENT_DELETE = 'ENTITLEMENT_DELETE';

    // Subscriptions
    public const string SUBSCRIPTION_CREATE = 'SUBSCRIPTION_CREATE';
    public const string SUBSCRIPTION_UPDATE = 'SUBSCRIPTION_UPDATE';
    public const string SUBSCRIPTION_DELETE = 'SUBSCRIPTION_DELETE';

    // Game Server
    public const string GAME_SERVER_UPDATE = 'GAME_SERVER_UPDATE';
    public const string GAME_SERVER_DELETE = 'GAME_SERVER_DELETE';

    // Webhook events, sent to the application's Webhook Events URL rather than the gateway
    // (see Discord::getWebhookEvents()). The ENTITLEMENT_* events above can arrive both ways.
    public const string APPLICATION_AUTHORIZED = 'APPLICATION_AUTHORIZED';
    /** For Social SDK apps, the only out-of-game sign that a user's tokens were revoked and their account unmerged. */
    public const string APPLICATION_DEAUTHORIZED = 'APPLICATION_DEAUTHORIZED';
    public const string LOBBY_MESSAGE_CREATE = 'LOBBY_MESSAGE_CREATE';
    public const string LOBBY_MESSAGE_UPDATE = 'LOBBY_MESSAGE_UPDATE';
    public const string LOBBY_MESSAGE_DELETE = 'LOBBY_MESSAGE_DELETE';
    public const string GAME_DIRECT_MESSAGE_CREATE = 'GAME_DIRECT_MESSAGE_CREATE';
    public const string GAME_DIRECT_MESSAGE_UPDATE = 'GAME_DIRECT_MESSAGE_UPDATE';
    public const string GAME_DIRECT_MESSAGE_DELETE = 'GAME_DIRECT_MESSAGE_DELETE';

    /**
     * The Discord client instance.
     *
     * @var Discord Client.
     */
    protected $discord;

    /**
     * The HTTP client.
     *
     * @var Http Client.
     */
    protected $http;

    /**
     * The Factory.
     *
     * @var Factory Factory.
     */
    protected $factory;

    /**
     * Constructs an event.
     *
     * @param Discord $discord The Discord client.
     */
    public function __construct(Discord $discord)
    {
        $this->discord = $discord;
        $this->http = $discord->getHttpClient();
        $this->factory = $discord->getFactory();
    }

    /**
     * Transforms the given data, and updates the Discord instance if necessary.
     *
     * @param Payload|object $data The data that was sent with the WebSocket.
     *
     * @return \Generator
     *
     * @since 10.0.0 Changed args from `Deferred &$deferred, $data` to `$data`, changed return from `void` to `Generator`.
     * @since 4.0.0
     */
    abstract public function handle($data);

    /**
     * Cache User repository from Event data.
     *
     * @param object $userdata `$data->user` or `$data->member->user`
     *
     * @since 7.0.0
     */
    protected function cacheUser(object $userdata): void
    {
        // Guard against partial payloads with no id — pushing one would key the
        // repository (and its cache) on null. Also tolerate being handed a
        // hydrated User part instead of raw gateway data: `(array)` on a Part
        // yields its internal props, not its attributes, so `create()` would
        // otherwise build a User with a null id.
        $id = $userdata->id ?? null;
        if ($id === null) {
            return;
        }

        $users = $this->discord->users;
        $isPart = $userdata instanceof User;

        if ($user = $users->get('id', $id)) {
            if (! $isPart) {
                $user->fill((array) $userdata);
            }

            return;
        }

        $users->pushItem($isPart ? $userdata : $users->create($userdata, true));
    }

    /**
     * Cache Member repository from Event data.
     *
     * @param MemberRepository $members    `$guild->members`
     * @param array            $memberdata `(array) $data->member`
     *
     * @since 10.0.0
     */
    protected function cacheMember(MemberRepository $members, array $memberdata): void
    {
        if ($member = $members->get('id', $memberdata['user']->id)) {
            $member->fill($memberdata);
        } else {
            $members->pushItem($members->create($memberdata, true));
        }
    }

    /**
     * @return array
     */
    public function __debugInfo(): array
    {
        return [];
    }
}
