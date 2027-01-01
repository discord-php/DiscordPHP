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

namespace Discord\Parts\Guild;

use Carbon\Carbon;
use Discord\Builders\ChannelBuilder;
use Discord\Exceptions\FileNotFoundException;
use Discord\Helpers\ExCollectionInterface;
use Discord\Helpers\Multipart;
use Discord\Http\Endpoint;
use Discord\Http\Exceptions\NoPermissionsException;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Invite\Invite;
use Discord\Parts\StageInstance\StageInstance;
use Discord\Parts\Webhook\Webhook;
use Discord\Parts\Part;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\User;
use Discord\Repository\Guild\AuditLogRepository;
use Discord\Repository\Guild\BanRepository;
use Discord\Repository\Guild\ChannelRepository;
use Discord\Repository\Guild\EmojiRepository;
use Discord\Repository\Guild\InviteRepository;
use Discord\Repository\Guild\MemberRepository;
use Discord\Repository\Guild\RoleRepository;
use Discord\Repository\Guild\GuildJoinRequestRepository;
use Discord\Parts\Guild\AuditLog\AuditLog;
use Discord\Parts\Guild\AuditLog\Entry;
use Discord\Parts\Permissions\RolePermission;
use Discord\Parts\WebSockets\VoiceStateUpdate;
use Discord\Repository\Guild\AutoModerationRuleRepository;
use Discord\Repository\Guild\CommandPermissionsRepository;
use Discord\Repository\Guild\GuildCommandRepository;
use Discord\Repository\Guild\SoundRepository;
use Discord\Repository\Guild\StickerRepository;
use Discord\Repository\Guild\ScheduledEventRepository;
use Discord\Repository\Guild\GuildTemplateRepository;
use Discord\Repository\Guild\IntegrationRepository;
use Discord\Repository\Guild\MessageRepository;
use Discord\Repository\GuildRepository;
use Discord\Repository\VoiceStateRepository;
use Discord\Voice\Region;
use React\Promise\PromiseInterface;
use ReflectionClass;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Discord\Parts\Guild\NewMemberWelcome\ServerGuide;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Guild\WelcomeScreen\WelcomeScreen;
use Discord\Parts\Guild\WelcomeScreen\WelcomeChannel;
use Discord\Parts\Guild\Onboarding\Onboarding;

use function Discord\normalizePartId;
use function Discord\poly_strlen;
use function React\Promise\reject;
use function React\Promise\resolve;

/**
 * A Guild is Discord's equivalent of a server. It contains all the Members,
 * Channels, Roles, Bans etc.
 *
 * @link https://docs.discord.com/developers/resources/guild
 *
 * @since 2.0.0 Refactored as Part
 * @since 1.0.0
 *
 * @property      string              $id                            The unique identifier of the guild.
 * @property      string              $name                          The name of the guild.
 * @property      ?string|null        $icon                          The URL to the guild icon.
 * @property      ?string|null        $icon_hash                     The icon hash for the guild.
 * @property      ?string|null        $splash                        The URL to the guild splash.
 * @property      ?string|null        $splash_hash                   The splash hash for the guild.
 * @property      ?string|null        $discovery_splash              Discovery splash hash. Only for discoverable guilds.
 * @property-read User|null           $owner                         The owner of the guild.
 * @property      string              $owner_id                      The unique identifier of the owner of the guild.
 * @property      string              $permissions                   Total permissions for the user in the guild (excludes overwrites and implicit permissions).
 * @property      ?string|null        $region                        Voice region id for the guild (deprecated).
 * @property      string              $afk_channel_id                The unique identifier of the AFK channel ID.
 * @property      int                 $afk_timeout                   How long in seconds you will remain in the voice channel until you are moved into the AFK channel. Can be set to: 60, 300, 900, 1800, 3600.
 * @property      bool|null           $widget_enabled                Is server widget enabled.
 * @property      ?string|null        $widget_channel_id             Channel that the widget will create an invite to.
 * @property      int                 $verification_level            The verification level used for the guild.
 * @property      int                 $default_message_notifications Default notification level.
 * @property      int                 $explicit_content_filter       Explicit content filter level.
 * @property      string[]            $features                      An array of features that the guild has.
 * @property      int                 $mfa_level                     MFA level required to join.
 * @property      ?string|null        $application_id                Application that made the guild, if made by one.
 * @property      ?string|null        $system_channel_id             Channel that system notifications are posted in.
 * @property      int                 $system_channel_flags          Flags for the system channel.
 * @property      ?string|null        $rules_channel_id              Channel that the rules are in.
 * @property      int|null            $max_presences                 Maximum amount of presences allowed in the guild.
 * @property      int|null            $max_members                   Maximum amount of members allowed in the guild.
 * @property      ?string|null        $vanity_url_code               Vanity URL code for the guild.
 * @property      ?string|null        $description                   Guild description of a guild.
 * @property      ?string|null        $banner                        Banner hash.
 * @property      int                 $premium_tier                  Server boost level.
 * @property      int|null            $premium_subscription_count    Number of boosts in the guild.
 * @property      string              $preferred_locale              Preferred locale of the guild.
 * @property      ?string|null        $public_updates_channel_id     Notice channel id.
 * @property      int|null            $max_video_channel_users       Maximum amount of users allowed in a video channel.
 * @property      int|null            $max_stage_video_channel_users Maximum amount of users in a stage video channel.
 * @property      int|null            $approximate_member_count      Approximate number of members in this guild, returned from the GET /guilds/<id> endpoint when with_counts is true.
 * @property      int|null            $approximate_presence_count    Approximate number of non-offline members in this guild, returned from the GET /guilds/<id> endpoint when with_counts is true.
 * @property-read WelcomeScreen|null  $welcome_screen                The welcome screen of a Community guild, shown to new members, returned in an Invite's guild object. use `getWelcomeScreen` first to populate.
 * @property      int                 $nsfw_level                    The guild NSFW level.
 * @property      StickerRepository   $stickers                      Custom guild stickers.
 * @property      bool                $premium_progress_bar_enabled  Whether the guild has the boost progress bar enabled.
 * @property      ?string|null        $safety_alerts_channel_id      The id of the channel where admins and moderators of Community guilds receive safety alerts from Discord.
 * @property      ?IncidentsData|null $incidents_data                The incidents data for this guild.
 *
 * @property ?ServerGuide|null $server_guide The server guide for this guild, shown to new members and in the directory. Use `getServerGuide` first to populate.
 *
 * @property-read bool $feature_animated_banner                           Guild has access to set an animated guild banner image.
 * @property-read bool $feature_animated_icon                             Guild has access to set an animated guild icon.
 * @property-read bool $feature_application_command_permissions_v2        Guild is using the old permissions configuration behavior.
 * @property-read bool $feature_auto_moderation                           Guild has set up auto moderation rules.
 * @property-read bool $feature_banner                                    Guild has access to set a guild banner image.
 * @property-read bool $feature_community                                 Guild can enable welcome screen, Membership Screening, stage channels and discovery, and receives community updates.
 * @property-read bool $feature_creator_monetizable_provisional           Guild has enabled monetization.
 * @property-read bool $feature_creator_store_page                        Guild has enabled the role subscription promo page.
 * @property-read bool $feature_developer_support_server                  Guild has been set as a support server on the App Directory.
 * @property-read bool $feature_discoverable                              Guild is able to be discovered in the directory.
 * @property-read bool $feature_enhanced_role_colors                      Guild is able to set gradient colors to roles.
 * @property-read bool $feature_featurable                                Guild is able to be featured in the directory.
 * @property-read bool $feature_guild_tags                                Guild has access to set guild tags.
 * @property-read bool $feature_guests_enabled                            Guild has access to guest invites.
 * @property-read bool $feature_invites_disabled                          Guild has paused invites, preventing new users from joining.
 * @property-read bool $feature_invite_splash                             Guild has access to set an invite splash background.
 * @property-read bool $feature_member_verification_gate_enabled          Guild has enabled membership screening.
 * @property-read bool $feature_member_verification_manual_approval       guild requires manual approval of join requests to join.
 * @property-read bool $feature_monetization_enabled                      Guild has enabled monetization.
 * @property-read bool $feature_more_soundboard                           Guild has increased custom soundboard sound slots.
 * @property-read bool $feature_more_stickers                             Guild has increased custom sticker slots.
 * @property-read bool $feature_news                                      Guild has access to create announcement channels.
 * @property-read bool $feature_partnered                                 Guild is partnered.
 * @property-read bool $feature_preview_enabled                           Guild can be previewed before joining via membership screening or the directory.
 * @property-read bool $feature_prune_requires_admin                      Guild has enabled requiring admin to prune members.
 * @property-read bool $feature_raid_alerts_disabled                      Guild has disabled alerts for join raids in the configured safety alerts channel.
 * @property-read bool $feature_role_icons                                Guild is able to set role icons.
 * @property-read bool $feature_role_subscriptions_available_for_purchase Guild has role subscriptions that can be purchased.
 * @property-read bool $feature_role_subscriptions_enabled                Guild has enabled role subscriptions.
 * @property-read bool $feature_soundboard                                Guild has created soundboard sounds.
 * @property-read bool $feature_ticketed_events_enabled                   Guild has enabled ticketed events.
 * @property-read bool $feature_vanity_url                                Guild has access to set a vanity url.
 * @property-read bool $feature_verified                                  Guild is verified.
 * @property-read bool $feature_vip_regions                               Guild has access to set 384kbps bitrate in voice.
 * @property-read bool $feature_welcome_screen_enabled                    Guild has enabled the welcome screen.
 * @property-read bool $feature_guests_enabled                            Guild has access to guest invites.
 * @property-read bool $feature_guild_tags                                Guild access to set guild tags.
 * @property-read bool $feature_enhanced_role_colors                      Guild is able to set gradient colors to roles.
 *
 * @property Carbon|null              $joined_at              A timestamp of when the current user joined the guild.
 * @property bool|null                $large                  Whether the guild is considered 'large' (over 250 members).
 * @property int|null                 $member_count           How many members are in the guild.
 * @property MemberRepository         $members                Users in the guild.
 * @property ChannelRepository        $channels               Channels in the guild.
 * @property ScheduledEventRepository $guild_scheduled_events The scheduled events in the guild.
 *
 * @property AuditLogRepository           $audit_log
 * @property AutoModerationRuleRepository $auto_moderation_rules
 * @property BanRepository                $bans
 * @property GuildCommandRepository       $commands
 * @property CommandPermissionsRepository $command_permissions
 * @property EmojiRepository              $emojis
 * @property IntegrationRepository        $integrations
 * @property InviteRepository             $invites
 * @property GuildJoinRequestRepository   $join_requests
 * @property MessageRepository            $messages
 * @property RoleRepository               $roles
 * @property SoundRepository              $sounds
 * @property GuildTemplateRepository      $templates
 * @property VoiceStateRepository         $voice_states
 *
 * @property-read ExCollectionInterface<StageInstance>|StageInstance[] $stage_instances Deprecated; use `$channel->stage_instances`.
 */
class Guild extends Part
{
    use GuildTrait;

    public const string REGION_DEFAULT = 'us_west';

    /** Members will receive notifications for all messages by default. */
    public const int NOTIFICATION_ALL_MESSAGES = 0;
    /** Members will receive notifications only for messages that @mention them by default. */
    public const int NOTIFICATION_ONLY_MENTIONS = 1;

    /** Media content will not be scanned. */
    public const int EXPLICIT_CONTENT_FILTER_DISABLED = 0;
    /** Media content sent by members without roles will be scanned. */
    public const int EXPLICIT_CONTENT_FILTER_MEMBERS_WITHOUT_ROLES = 1;
    /** Media content sent by all members will be scanned. */
    public const int EXPLICIT_CONTENT_FILTER_ALL_MEMBERS = 2;

    /** Guild has no MFA/2FA requirement for moderation actions. */
    public const int MFA_NONE = 0;
    /** Guild has a 2FA requirement for moderation actions. */
    public const int MFA_ELEVATED = 1;

    /** Unrestricted. */
    public const int LEVEL_NONE = 0;
    /** @deprecated 10.36.32 use `GUILD::LEVEL_NONE` */
    #[\Deprecated(message: 'use `GUILD::LEVEL_NONE`', since: '10.36.32')]
    public const int LEVEL_OFF = 0;
    /** Must have verified email on account. */
    public const int LEVEL_LOW = 1;
    /** Must be registered on Discord for longer than 5 minutes. */
    public const int LEVEL_MEDIUM = 2;
    /** Must be a member of the server for longer than 10 minutes. */
    public const int LEVEL_HIGH = 3;
    /** @deprecated 10.36.32 use `GUILD::LEVEL_HIGH` */
    #[\Deprecated(message: 'use `GUILD::LEVEL_HIGH`', since: '10.36.32')]
    public const int LEVEL_TABLEFLIP = self::LEVEL_HIGH;
    /** Must have a verified phone number. */
    public const int LEVEL_VERY_HIGH = 4;
    /** @deprecated 10.36.32 use `GUILD::LEVEL_VERY_HIGH` */
    #[\Deprecated(message: 'use `GUILD::LEVEL_VERY_HIGH`', since: '10.36.32')]
    public const int LEVEL_DOUBLE_TABLEFLIP = self::LEVEL_VERY_HIGH;

    public const int NSFW_DEFAULT = 0;
    public const int NSFW_EXPLICIT = 1;
    public const int NSFW_SAFE = 2;
    public const int NSFW_AGE_RESTRICTED = 3;

    /** Guild has not unlocked any Server Boost perks. */
    public const int PREMIUM_NONE = 0;
    /** Guild has unlocked Server Boost level 1 perks. */
    public const int PREMIUM_TIER_1 = 1;
    /** Guild has unlocked Server Boost level 2 perks. */
    public const int PREMIUM_TIER_2 = 2;
    /** Guild has unlocked Server Boost level 3 perks. */
    public const int PREMIUM_TIER_3 = 3;

    /** Suppress member join notifications. */
    public const int SUPPRESS_JOIN_NOTIFICATIONS = (1 << 0);
    /** Suppress server boost notifications. */
    public const int SUPPRESS_PREMIUM_SUBSCRIPTION = (1 << 1);
    /** Suppress server setup tips. */
    public const int SUPPRESS_GUILD_REMINDER_NOTIFICATIONS = (1 << 2);
    /** Hide member join sticker reply buttons. */
    public const int SUPPRESS_JOIN_NOTIFICATION_REPLIES = (1 << 3);
    /** Suppress role subscription purchase and renewal notifications. */
    public const int SUPPRESS_ROLE_SUBSCRIPTION_PURCHASE_NOTIFICATIONS = (1 << 4);
    /** Hide role subscription sticker reply buttons. */
    public const int SUPPRESS_ROLE_SUBSCRIPTION_PURCHASE_NOTIFICATION_REPLIES = (1 << 5);
    /** Suppress emoji added notifications. */
    public const int SUPPRESS_UGC_ADDED_NOTIFICATIONS = (1 << 8);

    public const int HUB_TYPE_DEFAULT = 0;
    public const int HUB_TYPE_HIGH_SCHOOL = 1;
    public const int HUB_TYPE_COLLEGE = 2;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'name',
        'icon',
        'icon_hash',
        'splash',
        'discovery_splash',
        'owner',
        'owner_id',
        'permissions',
        'region',
        'afk_channel_id',
        'afk_timeout',
        'widget_enabled',
        'widget_channel_id',
        'verification_level',
        'default_message_notifications',
        'explicit_content_filter',
        'roles',
        'features',
        'mfa_level',
        'application_id',
        'system_channel_id',
        'system_channel_flags',
        'rules_channel_id',
        'max_presences',
        'max_members',
        'vanity_url_code',
        'description',
        'banner',
        'premium_tier',
        'premium_subscription_count',
        'preferred_locale',
        'public_updates_channel_id',
        'max_video_channel_users',
        'max_stage_video_channel_users',
        'approximate_member_count',
        'approximate_presence_count',
        'welcome_screen',
        'nsfw_level',
        'stickers',
        'premium_progress_bar_enabled',
        'safety_alerts_channel_id',
        'incidents_data',

        // events
        'joined_at',
        'large',
        'member_count',

        // repositories
        'channels',
        'emojis',
        'voice_states',

        // undocumented
        'hub_type',

        // internal
        'server_guide',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $visible = [
        'feature_animated_banner',
        'feature_animated_icon',
        'feature_application_command_permissions_v2',
        'feature_auto_moderation',
        'feature_banner',
        'feature_community',
        'feature_creator_monetizable_provisional',
        'feature_creator_store_page',
        'feature_developer_support_server',
        'feature_discoverable',
        'feature_featurable',
        'feature_invites_disabled',
        'feature_invite_splash',
        'feature_member_verification_gate_enabled',
        'feature_member_verification_manual_approval',
        'feature_more_soundboard',
        'feature_more_stickers',
        'feature_news',
        'feature_partnered',
        'feature_preview_enabled',
        'feature_raid_alerts_disabled',
        'feature_role_icons',
        'feature_role_subscriptions_available_for_purchase',
        'feature_role_subscriptions_enabled',
        'feature_soundboard',
        'feature_ticketed_events_enabled',
        'feature_vanity_url',
        'feature_verified',
        'feature_vip_regions',
        'feature_welcome_screen_enabled',
        'feature_guests_enabled',
        'feature_guild_tags',
        'feature_enhanced_role_colors',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $repositories = [
        'roles' => RoleRepository::class,
        'emojis' => EmojiRepository::class,
        'stickers' => StickerRepository::class,
        'members' => MemberRepository::class,
        'channels' => ChannelRepository::class,
        'guild_scheduled_events' => ScheduledEventRepository::class,

        'audit_log' => AuditLogRepository::class,
        'auto_moderation_rules' => AutoModerationRuleRepository::class,
        'bans' => BanRepository::class,
        'commands' => GuildCommandRepository::class,
        'command_permissions' => CommandPermissionsRepository::class,
        'integrations' => IntegrationRepository::class,
        'invites' => InviteRepository::class,
        'join_requests' => GuildJoinRequestRepository::class,
        'messages' => MessageRepository::class,
        'sounds' => SoundRepository::class,
        'templates' => GuildTemplateRepository::class,
        'voice_states' => VoiceStateRepository::class,
    ];

    /**
     * Attempts to save a channel to the Discord servers.
     *
     * @link https://docs.discord.com/developers/resources/guild#create-guild-channel
     *
     * @since 10.25.2
     *
     * @param Channel|ChannelBuilder|string $channel The Channel builder that should be converted into a channel, or the name of the channel.
     * @param string|null                   $reason  Reason for Audit Log.
     *
     * @return PromiseInterface<Channel>
     */
    public function createChannel($channel, ?string $reason = null): PromiseInterface
    {
        return $this->channels->createChannel($this->id, $channel, $reason);
    }

    /**
     * Modifies the current member (no validation).
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-current-member-json-params
     *
     * @since 10.30.0
     *
     * @param array        $params           The parameters to modify.
     * @param ?string|null $params['nick']   Value to set user's nickname to.
     * @param ?string|null $params['banner'] Data URI base64 encoded banner image.
     * @param ?string|null $params['avatar'] Data URL base64 encoded avatar image.
     * @param ?string|null $params['bio']    Guild member bio.
     * @param string|null  $reason           Reason for Audit Log.
     *
     * @return PromiseInterface<self>
     */
    public function modifyCurrentMember(array $params, ?string $reason = null): PromiseInterface
    {
        return $this->members->modifyCurrentMember($this->id, $params, $reason);
    }

    /**
     * @inheritDoc
     */
    protected function setChannelsAttribute(?array $channels): void
    {
        $channelsDiscrim = $this->channels->discrim;
        $clean = array_diff($this->channels->keys(), array_column($channels ?? [], $channelsDiscrim));
        foreach ($channels ?? [] as $channel) {
            $channel = (array) $channel;
            /** @var ?Channel */
            if ($channelPart = $this->channels->offsetGet($channel[$channelsDiscrim])) {
                $channelPart->fill($channel);
            } else {
                /** @var Channel */
                $channelPart = $this->channels->create($channel, $this->created);
                $channelPart->created = &$this->created;
            }
            $this->channels->pushItem($channelPart);
        }

        $this->channels->cache->deleteMultiple($clean);
    }

    /**
     * Sets the roles attribute.
     *
     * @param ExCollectionInterface<Role>|Role[]|null $roles
     */
    protected function setRolesAttribute($roles): void
    {
        if ($roles instanceof ExCollectionInterface) {
            $roles = $roles->jsonSerialize();
        }
        $roles ??= [];
        if (! is_array($roles)) {
            throw new \InvalidArgumentException('Roles must be an array or ExCollectionInterface.');
        }

        $rolesDiscrim = $this->roles->discrim;
        foreach ($roles as $role) {
            $role = (array) $role;
            /** @var ?Role */
            if ($rolePart = $this->roles->offsetGet($role[$rolesDiscrim])) {
                $rolePart->fill($role);
            } else {
                /** @var Role */
                $rolePart = $this->roles->create($role, $this->created);
                $rolePart->created = &$this->created;
            }
            $this->roles->pushItem($rolePart);
        }

        if (! empty($this->attributes['roles']) && $clean = array_diff(array_column($this->attributes['roles'], $rolesDiscrim), array_column($roles ?? [], $rolesDiscrim))) {
            $this->roles->cache->deleteMultiple($clean);
        }

        $this->attributes['roles'] = $roles;
    }

    /**
     * Sets the emojis attribute.
     *
     * @param ?array $emojis
     */
    protected function setEmojisAttribute(?array $emojis): void
    {
        $emojisDiscrim = $this->emojis->discrim;
        foreach ($emojis ?? [] as $emoji) {
            $emoji = (array) $emoji;
            /** @var ?Emoji */
            if ($emojiPart = $this->emojis->offsetGet($emoji[$emojisDiscrim])) {
                $emojiPart->fill($emoji);
            } else {
                /** @var Emoji */
                $emojiPart = $this->emojis->create($emoji, $this->created);
                $emojiPart->created = &$this->created;
            }
            $this->emojis->pushItem($emojiPart);
        }

        if (! empty($this->attributes['emojis']) && $clean = array_diff(array_column($this->attributes['emojis'], $emojisDiscrim), array_column($emojis ?? [], $emojisDiscrim))) {
            $this->emojis->cache->deleteMultiple($clean);
        }

        $this->attributes['emojis'] = $emojis;
    }

    /**
     * Sets the stickers attribute.
     *
     * @param ?array $stickers
     */
    protected function setStickersAttribute(?array $stickers): void
    {
        $stickersDiscrim = $this->stickers->discrim;
        foreach ($stickers ?? [] as $sticker) {
            $sticker = (array) $sticker;
            /** @var ?Sticker */
            if ($stickerPart = $this->stickers->offsetGet($sticker[$stickersDiscrim])) {
                $stickerPart->fill($sticker);
            } else {
                /** @var Sticker */
                $stickerPart = $this->stickers->create($sticker, $this->created);
                $stickerPart->created = &$this->created;
            }
            $this->stickers->pushItem($stickerPart);
        }

        if (! empty($this->attributes['stickers']) && $clean = array_diff(array_column($this->attributes['stickers'], $stickersDiscrim), array_column($stickers ?? [], $stickersDiscrim))) {
            $this->stickers->cache->deleteMultiple($clean);
        }

        $this->attributes['stickers'] = $stickers;
    }

    /**
     * Returns the incidents data attribute.
     *
     * @link https://docs.discord.com/developers/resources/guild#incidents-data-object
     *
     * @return IncidentsData|null
     */
    protected function getIncidentsDataAttribute(): ?IncidentsData
    {
        return $this->attributePartHelper('incidents_data', IncidentsData::class);
    }

    /**
     * Returns the server guide attribute.
     *
     * @return ServerGuide|null
     *
     * @since 10.47.0
     */
    protected function getServerGuideAttribute(): ?ServerGuide
    {
        return $this->attributePartHelper('server_guide', ServerGuide::class);
    }

    /**
     * Fetches the server guide (new member welcome) for the guild.
     *
     * @param bool $fresh Whether to bypass cache and fetch fresh data.
     *
     * @since 10.47.0
     *
     * @return PromiseInterface<?ServerGuide>
     */
    public function getServerGuide(bool $fresh = false): PromiseInterface
    {
        if (! $fresh && $serverGuide = $this->server_guide) {
            return resolve($serverGuide);
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_NEW_MEMBER_WELCOME, $this->id))->then(function ($response) {
            if ($response === null) {
                $this->attributes['server_guide'] = null;

                return null;
            }

            $this->attributes['server_guide'] = $response;

            return $this->attributePartHelper('server_guide', ServerGuide::class);
        });
    }

    /**
     * Returns the channels invites.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-invites
     *
     * @throws NoPermissionsException Missing manage_guild permission.
     *
     * @return PromiseInterface<ExCollectionInterface<Invite>|Invite[]>
     */
    public function getInvites(): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to get invites in the guild {$this->id}."));
            }
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_INVITES, $this->id))->then(function ($response) {
            /** @var ExCollectionInterface<Invite> $invites */
            $invites = $this->discord->getCollectionClass()::for(Invite::class, 'code');

            foreach ($response as $invite) {
                $invite = $this->factory->part(Invite::class, (array) $invite, true);
                $invites->pushItem($invite);
            }

            return $invites;
        });
    }

    /**
     * Returns a list of guild webhook objects.
     *
     * @link https://docs.discord.com/developers/resources/webhook#get-guild-webhooks
     *
     * @since 10.46.0
     *
     * @throws NoPermissionsException Missing manage_webhooks permission.
     *
     * @return PromiseInterface<ExCollectionInterface<Webhook>|Webhook[]>
     */
    public function getWebhooks(): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_webhooks) {
                return reject(new NoPermissionsException("You do not have permission to get webhooks for the guild {$this->id}."));
            }
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_WEBHOOKS, $this->id))->then(function ($response) {
            $response = (array) $response;

            /** @var ExCollectionInterface<Webhook> $webhooks */
            $webhooks = $this->discord->getCollectionClass()::for(Webhook::class);

            foreach ($response as $webhook) {
                $webhooks->pushItem($this->factory->part(Webhook::class, (array) $webhook, true));
            }

            return $webhooks;
        });
    }

    /**
     * Unbans a member. Alias for `$guild->bans->unban($user)`.
     *
     * @see BanRepository::unban()
     *
     * @param User|string $user
     *
     * @throws NoPermissionsException Missing ban_members permission.
     *
     * @return PromiseInterface
     */
    public function unban($user): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->ban_members) {
                return reject(new NoPermissionsException("You do not have permission to ban members in the guild {$this->id}."));
            }
        }

        return $this->bans->unban($user);
    }

    /**
     * Returns the owner.
     *
     * @return User|null
     */
    protected function getOwnerAttribute(): ?User
    {
        return $this->discord->users->get('id', $this->owner_id);
    }

    /**
     * Returns the joined_at attribute.
     *
     * @return Carbon|null The joined_at attribute.
     *
     * @throws \Exception
     */
    protected function getJoinedAtAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('joined_at');
    }

    /**
     * Returns the channels stage instances.
     *
     * @deprecated 10.0.0 Use `$channel->stage_instances`
     *
     * @return ExCollectionInterface<StageInstance>|StageInstance[]
     */
    protected function getStageInstancesAttribute(): ExCollectionInterface
    {
        /** @var ExCollectionInterface<StageInstance> $stage_instances */
        $stage_instances = $this->discord->getCollectionClass()::for(StageInstance::class);

        if ($channels = $this->channels) {
            /** @var Channel */
            foreach ($channels as $channel) {
                $stage_instances->merge($channel->stage_instances);
            }
        }

        return $stage_instances;
    }

    /**
     * Returns a list of voice region objects for the guild.
     *
     * Unlike the similar /voice route, this returns VIP servers when the guild is VIP-enabled.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-voice-regions
     *
     * @return PromiseInterface<ExCollectionInterface<Region>|Region[]>
     */
    public function getVoiceRegions(): PromiseInterface
    {
        return $this->http->get(Endpoint::bind(Endpoint::GUILD_REGIONS, $this->id))->then(function ($response) {
            /** @var ExCollectionInterface<Region> $regions */
            $regions = $this->discord->getCollectionClass()::for(Region::class);

            foreach ($response as $region) {
                $regions->pushItem($this->factory->part(Region::class, (array) $region, true));
            }

            return $regions;
        });
    }

    /**
     * Returns the current user's voice state in the guild.
     *
     * @since 10.26.0
     *
     * @link https://docs.discord.com/developers/resources/voice#get-current-user-voice-state
     *
     * @return PromiseInterface<VoiceStateUpdate>
     */
    public function getCurrentUserVoiceState(): PromiseInterface
    {
        return $this->voice_states->getCurrentUserVoiceState($this->id);
    }

    /**
     * Returns a partial invite object for guilds with that feature enabled.
     *
     * Requires the `MANAGE_GUILD` permission. `code` will be null if a vanity url for the guild is not set.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-vanity-url
     *
     * @return PromiseInterface<string|null> Vanity URL code or null if no vanity URL is set.
     */
    public function fetchVanityUrl(): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to get the vanity URL for the guild {$this->id}."));
            }
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_VANITY_URL, $this->id))
            ->then(function ($response) {
                $response = (array) $response;

                if (! isset($response['code'])) {
                    return null;
                }

                if ($invite = $this->invites->get('code', $response['code'])) {
                    return (string) $invite;
                }

                $invite = new Invite($this->discord, $response, true);
                $this->invites->pushItem($invite);

                return (string) $invite;
            });
    }

    /**
     * Modify the current user's voice state in the guild.
     *
     * Caveats:
     * - channel_id must currently point to a stage channel.
     * - Current user must already have joined channel_id.
     * - You must have the MUTE_MEMBERS permission to unsuppress yourself. You can always suppress yourself.
     * - You must have the REQUEST_TO_SPEAK permission to request to speak. You can always clear your own request to speak.
     * - You are able to set request_to_speak_timestamp to any present or future time.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-current-user-voice-state
     *
     * @param array               $data
     * @param ?string|null        $data['channel_id']                 The ID of the channel the user is currently in.
     * @param ?bool|null          $data['suppress']                   Toggles the user's suppress state.
     * @param ?Carbon|string|null $data['request_to_speak_timestamp'] ISO8601 timestamp to set the user's request to speak.
     *
     * @return PromiseInterface
     */
    public function modifyCurrentUserVoiceState(array $data): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (isset($data['suppress']) && $data['suppress'] === false) {
                if (! $botperms->mute_members) {
                    return reject(new NoPermissionsException("You do not have permission to mute members in the guild {$this->id}."));
                }
            }

            if (isset($data['request_to_speak_timestamp'])) {
                if (! $botperms->request_to_speak) {
                    return reject(new NoPermissionsException("You do not have permission to request to speak in the guild {$this->id}."));
                }
            }
        }

        return $this->voice_states->modifyCurrentUserVoiceState($this->id, $data);
    }

    /**
     * Returns the specified user's voice state in the guild.
     *
     * If the specified user is connected to a voice channel, the current user must have permission to connect to the channel.
     *
     * @link https://docs.discord.com/developers/resources/voice#get-user-voice-state
     *
     * @param Member|User|string $user The user or user ID.
     *
     * @return PromiseInterface<VoiceStateUpdate>
     */
    public function getUserVoiceState($user): PromiseInterface
    {
        return $this->voice_states->getUserVoiceState($this->id, $user);
    }

    /**
     * Updates another user's voice state.
     *
     * Caveats:
     * - channel_id must currently point to a stage channel.
     * - User must already have joined channel_id.
     * - You must have the MUTE_MEMBERS permission. (Since suppression is the only thing that is available currently.)
     * - When unsuppressed, non-bot users will have their request_to_speak_timestamp set to the current time. Bot users will not.
     * - When suppressed, the user will have their request_to_speak_timestamp removed.
     *
     * @link https://docs.discord.com/developers/resources/voice#modify-user-voice-state
     *
     * @param Member|User|string $user               The user ID.
     * @param array              $data
     * @param ?string|null       $data['channel_id'] The ID of the channel the user is currently in.
     * @param ?bool|null         $data['suppress']   Toggles the user's suppress state.
     *
     * @return PromiseInterface
     */
    public function modifyUserVoiceState($user, array $data): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->mute_members) {
                return reject(new NoPermissionsException("You do not have permission to mute members in the guild {$this->id}."));
            }
        }

        return $this->voice_states->modifyUserVoiceState($this->id, $user, $data);
    }

    /**
     * Creates a role.
     *
     * @link https://docs.discord.com/developers/resources/guild#create-guild-role
     *
     * @param array       $data   The data to fill the role with.
     * @param string|null $reason Reason for Audit Log.
     *
     * @throws NoPermissionsException Missing manage_roles permission.
     *
     * @return PromiseInterface<Role>
     */
    public function createRole(array $data = [], ?string $reason = null): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_roles) {
                return reject(new NoPermissionsException("You do not have permission to manage roles in the guild {$this->id}."));
            }
        }

        return $this->roles->save($this->factory->part(Role::class, $data), $reason);
    }

    /**
     * Creates an Emoji for the guild.
     *
     * @link https://docs.discord.com/developers/resources/emoji#create-guild-emoji
     *
     * @param array       $options          An array of options.
     * @param string      $options['name']  Name of the emoji.
     * @param string|null $options['image'] The 128x128 emoji image (if not using `$filepath`).
     * @param array|null  $options['roles'] Roles allowed to use this emoji.
     * @param string|null $filepath         The path to the file if specified will override image data string.
     * @param string|null $reason           Reason for Audit Log.
     *
     * @throws NoPermissionsException Missing create_guild_expressions permission.
     * @throws FileNotFoundException  File does not exist.
     *
     * @return PromiseInterface<Emoji>
     */
    public function createEmoji(array $options, ?string $filepath = null, ?string $reason = null): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver
            ->setDefined([
                'name',
                'image',
                'roles',
            ])
            ->setRequired('name')
            ->setAllowedTypes('name', 'string')
            ->setAllowedTypes('image', 'string')
            ->setAllowedTypes('roles', 'array')
            ->setDefault('roles', []);

        if (null === $filepath) {
            $resolver->setRequired('image');
        }

        $options = $resolver->resolve($options);

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->create_guild_expressions) {
                return reject(new NoPermissionsException("You do not have permission to create emojis in the guild {$this->id}."));
            }
        }

        if (isset($filepath)) {
            if (! file_exists($filepath)) {
                return reject(new FileNotFoundException("File does not exist at path {$filepath}."));
            }

            $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
            if ($extension === 'jpg') {
                $extension = 'jpeg';
            }
            $contents = file_get_contents($filepath);

            $options['image'] = "data:image/{$extension};base64,".base64_encode($contents);
        }

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->post(Endpoint::bind(Endpoint::GUILD_EMOJIS, $this->id), $options, $headers)
            ->then(function ($response) {
                if (! $emojiPart = $this->emojis->get('id', $response->id)) {
                    $emojiPart = $this->emojis->create($response, true);
                    $this->emojis->pushItem($emojiPart);
                }

                return $emojiPart;
            });
    }

    /**
     * Creates a Sticker for the guild.
     *
     * @link https://docs.discord.com/developers/resources/sticker#create-guild-sticker
     *
     * @param array       $options                An array of options.
     * @param string      $options['name']        Name of the sticker.
     * @param string|null $options['description'] Description of the sticker (empty or 2-100 characters).
     * @param string      $options['tags']        Autocomplete/suggestion tags for the sticker (max 200 characters).
     * @param string      $filepath               The sticker file to upload, must be a PNG, APNG, or Lottie JSON file, max 512 KB.
     * @param string|null $reason                 Reason for Audit Log.
     *
     * @throws NoPermissionsException Missing create_guild_expressions permission.
     * @throws FileNotFoundException  The file does not exist.
     * @throws \LengthException       Description is not 2-100 characters long.
     * @throws \DomainException       File format is not PNG, APNG, or Lottie JSON.
     * @throws \RuntimeException      Guild is not verified or partnered to upload Lottie stickers.
     *
     * @return PromiseInterface<Sticker>
     */
    public function createSticker(array $options, string $filepath, ?string $reason = null): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver
            ->setDefined([
                'name',
                'description',
                'tags',
            ])
            ->setRequired(['name', 'tags'])
            ->setAllowedTypes('name', 'string')
            ->setAllowedTypes('description', 'string')
            ->setAllowedTypes('tags', 'string')
            ->setDefault('description', '');

        $options = $resolver->resolve($options);

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->create_guild_expressions) {
                return reject(new NoPermissionsException("You do not have permission to create stickers in the guild {$this->id}."));
            }
        }

        if (! file_exists($filepath)) {
            return reject(new FileNotFoundException("File does not exist at path {$filepath}."));
        }

        $descLength = poly_strlen($options['description']);
        if ($descLength > 100 || $descLength === 1) {
            return reject(new \LengthException("Description must be 2 to 100 characters, given {$descLength}."));
        }

        $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

        if (function_exists('mime_content_type')) {
            $contentType = \mime_content_type($filepath);
        } else {
            $contentTypes = [
                'png' => 'image/png',
                'apng' => 'image/apng',
                //'gif' => 'image/gif', // Currently disabled in API
                'lottie' => 'application/json',
            ];

            if (! array_key_exists($extension, $contentTypes)) {
                return reject(new \DomainException("File format must be PNG, APNG, or Lottie JSON, given {$extension}."));
            }

            $contentType = $contentTypes[$extension];
        }

        if ($extension === 'lottie' && ! ($this->feature_verified || $this->feature_partnered)) {
            return reject(new \RuntimeException('Lottie stickers can be only uploaded in verified or partnered guilds.'));
        }

        $contents = file_get_contents($filepath);

        $multipart = new Multipart([
            [
                'name' => 'name',
                'content' => $options['name'],
            ],
            [
                'name' => 'description',
                'content' => $options['description'],
            ],
            [
                'name' => 'tags',
                'content' => $options['tags'],
            ],
            [
                'name' => 'file',
                'filename' => basename($filepath),
                'content' => $contents,
                'headers' => [
                    'Content-Type' => $contentType,
                ],
            ],
        ]);

        $headers = $multipart->getHeaders();
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->post(Endpoint::bind(Endpoint::GUILD_STICKERS, $this->id), (string) $multipart, $headers)
            ->then(function ($response) {
                if (! $stickerPart = $this->stickers->get('id', $response->id)) {
                    $stickerPart = $this->stickers->create($response, true);
                    $this->stickers->pushItem($stickerPart);
                }

                return $stickerPart;
            });
    }

    /**
     * Leaves the guild.
     *
     * @return PromiseInterface
     */
    public function leave(): PromiseInterface
    {
        return $this->discord->guilds->leave($this->id);
    }

    /**
     * Transfers ownership of the guild to another member.
     *
     * @param Member|int  $member The member to transfer ownership to.
     * @param string|null $reason Reason for Audit Log.
     *
     * @throws \RuntimeException Ownership not transferred correctly.
     *
     * @return PromiseInterface<self>
     */
    public function transferOwnership($member, ?string $reason = null): PromiseInterface
    {
        if (! is_string($member)) {
            $member = $member->id;
        }

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD, $this->id), ['owner_id' => $member], $headers)->then(function ($response) use ($member) {
            if ($response->owner_id !== $member) {
                throw new \RuntimeException('Ownership was not transferred correctly.');
            }

            return $this;
        });
    }

    /**
     * Validates the specified region.
     *
     * @deprecated 10.0.0 Use `Channel::$rtc_region`.
     *
     * @return PromiseInterface
     *
     * @see Guild::REGION_DEFAULT The default region.
     */
    #[\Deprecated(message: 'Use `Channel::$rtc_region`.', since: '10.0.0')]
    public function validateRegion(): PromiseInterface
    {
        return $this->getVoiceRegions()->then(function () {
            $regions = $this->regions->map(fn ($region) => $region->id)->jsonSerialize();

            if (! in_array($this->region, $regions)) {
                return self::REGION_DEFAULT;
            }

            return 'deprecated';
        });
    }

    /**
     * Returns an audit log object for the query.
     *
     * @link https://docs.discord.com/developers/resources/audit-log#get-guild-audit-log
     *
     * @param array                   $queryparams                An array of options.
     * @param string|Member|User|null $queryparams['user_id']     filter the log for actions made by a user
     * @param int|null                $queryparams['action_type'] the type of audit log event
     * @param string|Entry|null       $queryparams['before']      filter the log before a certain entry id (sort by descending)
     * @param string|Entry|null       $queryparams['after']       filter the log after a certain entry id (sort by ascending)
     * @param int|null                $queryparams['limit']       how many entries are returned (default 50, minimum 1, maximum 100)
     *
     * @throws NoPermissionsException Missing view_audit_log permission.
     *
     * @return PromiseInterface<AuditLog>
     */
    public function getAuditLog(array $queryparams = []): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'user_id',
            'action_type',
            'before',
            'after',
            'limit',
        ])
        ->setAllowedTypes('user_id', ['string', 'int', Member::class, User::class])
        ->setAllowedTypes('action_type', 'int')
        ->setAllowedTypes('before', ['string', 'int', Entry::class])
        ->setAllowedTypes('after', ['string', 'int', Entry::class])
        ->setAllowedTypes('limit', 'int')
        ->setAllowedValues('action_type', array_values(new ReflectionClass(Entry::class)->getConstants()))
        ->setAllowedValues('limit', fn ($value) => ($value >= 1 && $value <= 100))
        ->setNormalizer('user_id', normalizePartId())
        ->setNormalizer('before', normalizePartId())
        ->setNormalizer('after', normalizePartId());

        $queryparams = $resolver->resolve($queryparams);

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->view_audit_log) {
                return reject(new NoPermissionsException("You do not have permission to view audit log in the guild {$this->id}."));
            }
        }

        return $this->audit_log->freshen($queryparams);
    }

    /**
     * Returns the bot's permissions in the guild.
     *
     * @return RolePermission|null
     */
    public function getBotPermissions(): ?RolePermission
    {
        return $this->members->get('id', $this->discord->id)?->getPermissions();
    }

    /**
     * Fetches a member's fully cascaded guild permissions, including @everyone.
     *
     * Proposed in discord/discord-api-docs#8695; the API may change before it is finalized.
     * Unlike Member::getPermissions(), this makes a REST request and needs no cached roles.
     * The result does not replace the member's channel-specific permissions or role cache.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-member-permissions
     * @since 10.71.0
     *
     * @param Member|User|string $member The member, user, or user ID.
     *
     * @return PromiseInterface<RolePermission>
     */
    public function fetchMemberPermissions(Member|User|string $member): PromiseInterface
    {
        $userId = $member instanceof Member || $member instanceof User ? $member->id : $member;

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_MEMBER_PERMISSIONS, $this->id, $userId))
            ->then(fn ($response) => $this->factory->part(RolePermission::class, ['bitwise' => $response->permissions], true));
    }

    /**
     * Fetches a role's guild permissions combined with @everyone's permissions.
     *
     * Proposed in discord/discord-api-docs#8695; the API may change before it is finalized.
     * The result does not replace Role::$permissions, which describes only that role.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-role-permissions
     * @since 10.71.0
     *
     * @param Role|string $role The role or role ID.
     *
     * @return PromiseInterface<RolePermission>
     */
    public function fetchRolePermissions(Role|string $role): PromiseInterface
    {
        $roleId = $role instanceof Role ? $role->id : $role;

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_ROLE_PERMISSIONS, $this->id, $roleId))
            ->then(fn ($response) => $this->factory->part(RolePermission::class, ['bitwise' => $response->permissions], true));
    }

    /**
     * Updates the positions of a list of given roles.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-role-positions
     *
     * @param ExCollectionInterface|array $roles Associative array where the LHS key is the position,
     *                                           and the RHS value is a `Role` object or a string ID,
     *                                           e.g. `[1 => 'role_id_1', 3 => 'role_id_3']`.
     *
     * @throws NoPermissionsException Missing manage_roles permission.
     *
     * @return PromiseInterface<self>
     */
    public function updateRolePositions($roles): PromiseInterface
    {
        if ($roles instanceof ExCollectionInterface) {
            $roles = $roles->jsonSerialize();
        }
        if (! is_array($roles)) {
            return reject(new \InvalidArgumentException('Roles must be an array of Role instances or Role IDs.'));
        }

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_roles) {
                return reject(new NoPermissionsException("You do not have permission to update role positions in the guild {$this->id}."));
            }
        }

        $payload = [];

        foreach ($roles as $position => $role) {
            $payload[] = [
                'id' => ($role instanceof Role) ? $role->id : $role,
                'position' => $position,
            ];
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD_ROLES, $this->id), $payload)
            ->then(function ($response) {
                foreach ($response as $role) {
                    if ($rolePart = $this->roles->get('id', $role->id)) {
                        $rolePart->fill((array) $role);
                    } else {
                        $rolePart = $this->roles->create($role, true);
                        $this->roles->pushItem($rolePart);
                    }
                }

                return $this;
            });
    }

    /**
     * Moves channels, in one request: their positions, and the category one of them is in.
     *
     * Discord answers with no content and sends a `CHANNEL_UPDATE` for each channel it moved; the cached
     * channels are updated as soon as the request succeeds, so they are right before those arrive.
     * A `parent_id` change is recorded as a `CHANNEL_UPDATE` audit-log entry for that channel.
     * Discord records a `CHANNEL_POSITION_UPDATE` only if the request also changes a position.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-channel-positions
     *
     * @param ExCollectionInterface|array $channels Either an associative array where the key is the position
     *                                              and the value a `Channel` or its ID, as
     *                                              {@see Guild::updateRolePositions()} takes, e.g.
     *                                              `[1 => 'channel_id_1', 3 => 'channel_id_3']`; or a list of
     *                                              arrays with `id` and any of `position`, `parent_id`,
     *                                              `lock_permissions` and `flags`. At most one entry may
     *                                              change `parent_id`.
     *
     * @throws NoPermissionsException Missing manage_channels permission.
     *
     * @return PromiseInterface<self>
     *
     * @since 10.60.0
     */
    public function updateChannelPositions($channels): PromiseInterface
    {
        if ($channels instanceof ExCollectionInterface) {
            $channels = $channels->jsonSerialize();
        }
        if (! is_array($channels)) {
            return reject(new \InvalidArgumentException('Channels must be an array of Channel instances, channel IDs or arrays with an id.'));
        }

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_channels) {
                return reject(new NoPermissionsException("You do not have permission to move channels in the guild {$this->id}."));
            }
        }

        $payload = [];

        foreach ($channels as $position => $channel) {
            if (is_array($channel)) {
                if (($channel['id'] ?? null) instanceof Part) {
                    $channel['id'] = $channel['id']->id;
                }
                if (($channel['parent_id'] ?? null) instanceof Part) {
                    $channel['parent_id'] = $channel['parent_id']->id;
                }
                $payload[] = $channel;

                continue;
            }

            $payload[] = [
                'id' => $channel instanceof Part ? $channel->id : (string) $channel,
                'position' => $position,
            ];
        }

        if (count(array_filter($payload, static fn (array $entry): bool => array_key_exists('parent_id', $entry))) > 1) {
            return reject(new \InvalidArgumentException('Only one channel can move to another category in a single request.'));
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD_CHANNELS, $this->id), $payload)
            ->then(function () use ($payload) {
                foreach ($payload as $entry) {
                    if (isset($entry['id']) && $channel = $this->channels->get('id', $entry['id'])) {
                        $channel->fill(array_intersect_key($entry, array_flip(['position', 'parent_id', 'flags'])));
                    }
                }

                return $this;
            });
    }

    /**
     * Pauses invites or direct messages in the guild for up to 24 hours, or resumes them, as the server's
     * security actions do in the client.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-incident-actions
     *
     * @param array                          $options
     * @param \DateTimeInterface|string|null $options['invites_disabled_until'] When invites resume, at most 24 hours from now; null resumes them now.
     * @param \DateTimeInterface|string|null $options['dms_disabled_until']     When direct messages resume, at most 24 hours from now; null resumes them now.
     *
     * @throws NoPermissionsException Missing manage_guild permission.
     *
     * @return PromiseInterface<IncidentsData> The guild's incident actions as they now are.
     *
     * @since 10.60.0
     */
    public function updateIncidentActions(array $options): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to change incident actions in the guild {$this->id}."));
            }
        }

        $payload = [];

        foreach (['invites_disabled_until', 'dms_disabled_until'] as $action) {
            if (array_key_exists($action, $options)) {
                $until = $options[$action];
                $payload[$action] = $until instanceof \DateTimeInterface ? $until->format(\DateTimeInterface::ATOM) : $until;
            }
        }

        if ([] === $payload) {
            return reject(new \InvalidArgumentException('Give `invites_disabled_until`, `dms_disabled_until`, or both.'));
        }

        return $this->http->put(Endpoint::bind(Endpoint::GUILD_INCIDENT_ACTIONS, $this->id), $payload)
            ->then(function ($response): IncidentsData {
                $this->attributes['incidents_data'] = $response;

                return $this->incidents_data;
            });
    }

    /**
     * Returns a list of guild member objects whose username or nickname starts
     * with a provided string.
     *
     * @link https://docs.discord.com/developers/resources/guild#search-guild-members
     *
     * @param array       $options          An array of options. All fields are optional.
     * @param string|null $options['query'] Query string to match username(s) and nickname(s) against
     * @param int|null    $options['limit'] How many entries are returned (default 1, minimum 1, maximum 1000)
     *
     * @return PromiseInterface<ExCollectionInterface<Member>|Member[]>
     */
    public function searchMembers(array $options): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'query',
            'limit',
        ])
        ->setDefault('limit', 1)
        ->setAllowedTypes('query', 'string')
        ->setAllowedTypes('limit', 'int')
        ->setAllowedValues('limit', fn ($value) => ($value >= 1 && $value <= 1000));

        $options = $resolver->resolve($options);

        $endpoint = Endpoint::bind(Endpoint::GUILD_MEMBERS_SEARCH, $this->id);
        $endpoint->addQuery('query', $options['query']);
        $endpoint->addQuery('limit', $options['limit']);

        return $this->http->get($endpoint)->then(function ($responses) {
            /** @var ExCollectionInterface<Member> $members */
            $members = $this->discord->getCollectionClass()::for(Member::class);

            foreach ($responses as $response) {
                if (! $member = $this->members->get('id', $response->user->id)) {
                    $member = $this->members->create($response, true);
                    $this->members->pushItem($member);
                }

                $members->pushItem($member);
            }

            return $members;
        });
    }

    /**
     * Returns the number of members that would be removed in a prune operation.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-prune-count
     *
     * @param array                $options                  An array of options.
     * @param int|null             $options['days']          Number of days to count prune for (1-30), defaults to 7.
     * @param string[]|Role[]|null $options['include_roles'] Roles to include, defaults to none.
     *
     * @throws NoPermissionsException Missing kick_members permission.
     *
     * @return PromiseInterface<int> The number of members that would be removed.
     */
    public function getPruneCount(array $options = []): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if ($this->feature_prune_requires_admin) {
                if (! $botperms->administrator) {
                    return reject(new NoPermissionsException("You do not have permission to get prune count in the guild {$this->id}."));
                }
            } elseif (! ($botperms->kick_members && $botperms->manage_guild)) {
                return reject(new NoPermissionsException("You do not have permission to get prune count in the guild {$this->id}."));
            }
        }

        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'days',
            'include_roles',
        ])
        ->setDefault('days', 7)
        ->setAllowedTypes('days', 'int')
        ->setAllowedTypes('include_roles', 'array')
        ->setAllowedValues('days', fn ($value) => ($value >= 1 && $value <= 30))
        ->setNormalizer('include_roles', function ($option, $values) {
            foreach ($values as &$value) {
                if (! is_string($value)) {
                    $value = $value->id;
                }
            }

            return $values;
        });

        $options = $resolver->resolve($options);

        $endpoint = Endpoint::bind(Endpoint::GUILD_PRUNE, $this->id);
        $endpoint->addQuery('days', $options['days']);
        if (isset($options['include_roles'])) {
            $endpoint->addQuery('include_roles', implode(',', $options['include_roles']));
        }

        return $this->http->get($endpoint)->then(fn ($response) => $response->pruned);
    }

    /**
     * Begin a prune members operation.
     * For large guilds it's recommended to set the `compute_prune_count` option
     * to `false`, forcing 'pruned' to null.
     *
     * @link https://docs.discord.com/developers/resources/guild#begin-guild-prune
     *
     * @param array                $options                        An array of options.
     * @param int|null             $options['days']                Number of days to count prune for (1-30), defaults to 7.
     * @param int|null             $options['compute_prune_count'] Whether 'pruned' is returned, discouraged for large guilds.
     * @param string[]|Role[]|null $options['include_roles']       Roles to include, defaults to none.
     * @param string               $reason                         Reason for Audit Log.
     *
     * @throws NoPermissionsException Missing kick_members permission.
     *
     * @return PromiseInterface<?int> The number of members that were removed in the prune operation.
     */
    public function beginPrune(array $options = [], ?string $reason = null): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if ($this->feature_prune_requires_admin) {
                if (! $botperms->administrator) {
                    return reject(new NoPermissionsException("You do not have permission to prune members in the guild {$this->id}."));
                }
            } elseif (! ($botperms->kick_members && $botperms->manage_guild)) {
                return reject(new NoPermissionsException("You do not have permission to prune members in the guild {$this->id}."));
            }
        }

        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'days',
            'compute_prune_count',
            'include_roles',
        ])
        ->setDefaults(['days' => 7, 'compute_prune_count' => true])
        ->setAllowedTypes('days', 'int')
        ->setAllowedTypes('compute_prune_count', 'bool')
        ->setAllowedTypes('include_roles', 'array')
        ->setAllowedValues('days', fn ($value) => ($value >= 1 && $value <= 30))
        ->setNormalizer('include_roles', function ($option, $values) {
            foreach ($values as &$value) {
                if (! is_string($value)) {
                    $value = $value->id;
                }
            }

            return $values;
        });

        $options = $resolver->resolve($options);
        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http
            ->post(Endpoint::bind(Endpoint::GUILD_PRUNE, $this->id), $options, $headers)
            ->then(fn ($response) => $response->pruned);
    }

    /**
     * Get the Welcome Screen for the guild.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-welcome-screen
     *
     * @param bool $fresh Whether we should skip checking the cache.
     *
     * @throws NoPermissionsException Missing manage_guild permission when the welcome screen is not enabled.
     *
     * @return PromiseInterface<WelcomeScreen>
     */
    public function getWelcomeScreen(bool $fresh = false): PromiseInterface
    {
        if (! $this->feature_welcome_screen_enabled) {
            if ($botperms = $this->getBotPermissions()) {
                if (! $botperms->manage_guild) {
                    return reject(new NoPermissionsException("You do not have permission to get welcome screen of the guild {$this->id}."));
                }
            }
        }

        if (! $fresh && $welcomeScreen = $this->welcome_screen) {
            return resolve($welcomeScreen);
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_WELCOME_SCREEN, $this->id))->then(function ($response) {
            $this->attributes['welcome_screen'] = $response;

            return $this->attributePartHelper('welcome_screen', WelcomeScreen::class);
        });
    }

    /**
     * Returns the Welcome Screen object for the guild.
     *
     * @return WelcomeScreen|null
     */
    protected function getWelcomeScreenAttribute(): ?WelcomeScreen
    {
        return $this->attributePartHelper('welcome_screen', WelcomeScreen::class);
    }

    /**
     * Modify the guild's Welcome Screen. Requires the MANAGE_GUILD permission.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-welcome-screen
     *
     * @param array                 $options                     An array of options. All fields are optional.
     * @param bool|null             $options['enabled']          Whether the welcome screen is enabled.
     * @param WelcomeChannel[]|null $options['welcome_channels'] Channels linked in the welcome screen and their display options (maximum 5).
     * @param string|null           $options['description']      The server description to show in the welcome screen (maximum 140).
     *
     * @throws NoPermissionsException Missing manage_guild permission.
     *
     * @return PromiseInterface<WelcomeScreen> The updated Welcome Screen.
     */
    public function updateWelcomeScreen(array $options): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'enabled',
            'welcome_channels',
            'description',
        ])
        ->setAllowedTypes('enabled', 'bool')
        ->setAllowedTypes('welcome_channels', 'array')
        ->setAllowedTypes('description', 'string')
        ->setNormalizer('welcome_channels', function ($option, $values) {
            foreach ($values as &$value) {
                if ($value instanceof WelcomeChannel) {
                    $value = $value->getRawAttributes();
                }
            }

            return $values;
        });

        $options = $resolver->resolve($options);

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to update welcome screen of the guild {$this->id}."));
            }
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD_WELCOME_SCREEN, $this->id), $options)->then(function ($response) {
            $this->attributes['welcome_screen'] = $response;

            return $this->attributePartHelper('welcome_screen', WelcomeScreen::class);
        });
    }

    /**
     * Returns the guild Onboarding object.
     *
     * @since 10.46.0
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-onboarding
     *
     * @return PromiseInterface<Onboarding>
     */
    public function getOnboarding(): PromiseInterface
    {
        return $this->http->get(Endpoint::bind(Endpoint::GUILD_ONBOARDING, $this->id))
            ->then(fn ($response) => new Onboarding($this->discord, (array) $response, true));
    }

    /**
     * Modifies the guild onboarding configuration.
     *
     * All parameters are optional. Requires `MANAGE_GUILD` and `MANAGE_ROLES`.
     * Supports the `X-Audit-Log-Reason` header.
     *
     * @since 10.46.0
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-onboarding
     *
     * @param array       $options An array of options: 'prompts' (array), 'default_channel_ids' (array), 'enabled' (bool), 'mode' (string)
     * @param string|null $reason  Reason for Audit Log.
     *
     * @return PromiseInterface<Onboarding> The updated Onboarding object.
     */
    public function modifyOnboarding(array $options = [], ?string $reason = null): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! ($botperms->manage_guild && $botperms->manage_roles)) {
                return reject(new NoPermissionsException("You do not have permission to modify onboarding of the guild {$this->id}."));
            }
        }

        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'prompts',
            'default_channel_ids',
            'enabled',
            'mode',
        ])
        ->setAllowedTypes('prompts', 'array')
        ->setAllowedTypes('default_channel_ids', 'array')
        ->setAllowedTypes('enabled', 'bool')
        ->setAllowedTypes('mode', 'string')
        ->setNormalizer('default_channel_ids', function ($option, $values) {
            foreach ($values as &$value) {
                if (! is_string($value)) {
                    $value = (string) $value;
                }
            }

            return $values;
        });

        $options = $resolver->resolve($options);

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->put(Endpoint::bind(Endpoint::GUILD_ONBOARDING, $this->id), $options, $headers)
            ->then(fn ($response) => new Onboarding($this->discord, (array) $response, true));
    }

    /**
     * Fetch the Widget Settings for the guild.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-widget-settings
     *
     * @throws NoPermissionsException Missing manage_guild permission.
     *
     * @return PromiseInterface<object>
     */
    public function getWidgetSettings(): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to get widget settings of the guild {$this->id}."));
            }
        }

        return $this->http->get(Endpoint::bind(Endpoint::GUILD_WIDGET_SETTINGS, $this->id))->then(function ($response) {
            $this->widget_enabled = $response->enabled;
            $this->widget_channel_id = $response->channel_id;

            return $response;
        });
    }

    /**
     * Modify a guild widget settings object for the guild. All attributes may
     * be passed in with JSON and modified. Requires the MANAGE_GUILD permission.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-widget
     *
     * @param array   $options An array of options.
     *                         enabled => whether the widget is enabled
     *                         channel_id => the widget channel id
     * @param ?string $reason  Reason for Audit Log.
     *
     * @throws NoPermissionsException Missing manage_guild permission.
     *
     * @return PromiseInterface The updated guild widget object.
     */
    public function updateWidgetSettings(array $options, ?string $reason = null): PromiseInterface
    {
        $resolver = new OptionsResolver();
        $resolver->setDefined([
            'enabled',
            'channel_id',
        ])
        ->setAllowedTypes('enabled', 'bool')
        ->setAllowedTypes('channel_id', ['string', 'null']);

        $options = $resolver->resolve($options);

        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to update widget settings of the guild {$this->id}."));
            }
        }

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD_WIDGET_SETTINGS, $this->id), $options, $headers)->then(function ($response) {
            $this->widget_enabled = $response->enabled;
            $this->widget_channel_id = $response->channel_id;

            return $response;
        });
    }

    /**
     * Get the Widget for the guild.
     *
     * @link https://docs.discord.com/developers/resources/guild#get-guild-widget
     *
     * @return PromiseInterface<Widget>
     */
    public function getWidget(): PromiseInterface
    {
        return new Widget($this->discord, ['id' => $this->id])->fetch();
    }

    /**
     * Attempts to create an Invite to a channel in this guild where possible.
     *
     * @see Channel::createInvite()
     *
     * @throws \RuntimeException      No possible channels to create Invite on.
     * @throws NoPermissionsException
     *
     * @return PromiseInterface<Invite>
     */
    public function createInvite(...$args): PromiseInterface
    {
        $channel = $this->channels->find(function (Channel $channel) {
            if ($channel->canInvite()) {
                if ($botperms = $channel->getBotPermissions()) {
                    return $botperms->create_instant_invite;
                }

                return true;
            }

            return false;
        });

        if (! $channel) {
            return reject(new \RuntimeException("No channels found to create an Invite to the guild {$this->id}."));
        }

        return $channel->createInvite($args);
    }

    /**
     * Modify the Guild `mfa_level`, requires guild ownership.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-mfa-level
     *
     * @param int         $level  The new MFA level `Guild::MFA_NONE` or `Guild::MFA_ELEVATED`.
     * @param string|null $reason Reason for Audit Log.
     *
     * @return PromiseInterface<self> This guild.
     */
    public function updateMFALevel(int $level, ?string $reason = null): PromiseInterface
    {
        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->post(Endpoint::bind(Endpoint::GUILD_MFA, $this->id), ['level' => $level], $headers)->then(function ($response) {
            $this->mfa_level = $response->level;

            return $this;
        });
    }

    /**
     * Modify the guild feature.
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild
     * @link https://docs.discord.com/developers/resources/guild#guild-object-mutable-guild-features
     *
     * @param bool[]      $features Array of features to set/unset, e.g. `['COMMUNITY' => true, 'INVITES_DISABLED' => false]`.
     * @param string|null $reason   Reason for Audit Log.
     *
     * @throws \OutOfRangeException   Feature is not mutable.
     * @throws \RuntimeException      Guild feature is already set.
     * @throws NoPermissionsException Missing various permissions:
     *                                administrator for COMMUNITY or DISCOVERABLE.
     *                                manage_guild for INVITES_DISABLED or RAID_ALERTS_ENABLED.
     *
     * @return PromiseInterface<self> This guild.
     */
    public function setFeatures(array $features, ?string $reason = null): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if ((isset($features['COMMUNITY']) || isset($features['DISCOVERABLE'])) && ! $botperms->administrator) {
                return reject(new NoPermissionsException('You do not have administrator permission to modify the guild feature COMMUNITY or DISCOVERABLE.'));
            }
            if ((isset($features['INVITES_DISABLED']) || isset($features['RAID_ALERTS_ENABLED'])) && ! $botperms->manage_guild) {
                return reject(new NoPermissionsException('You do not have manage guild permission to modify the guild feature INVITES_DISABLED or RAID_ALERTS_ENABLED.'));
            }
        }

        $setFeatures = $this->features;
        foreach ($features as $feature => $set) {
            if (! in_array($feature, ['COMMUNITY', 'INVITES_DISABLED', 'DISCOVERABLE', 'RAID_ALERTS_ENABLED'])) {
                return reject(new \OutOfRangeException("Guild feature {$feature} is not mutable"));
            }
            $featureIdx = array_search($feature, $setFeatures);
            if ($set) {
                if ($featureIdx !== false) {
                    return reject(new \RuntimeException("Guild feature {$feature} is already set"));
                }
                $setFeatures[] = $feature;
            } else {
                if ($featureIdx === false) {
                    return reject(new \RuntimeException("Guild feature {$feature} is already not set"));
                }
                unset($setFeatures[$featureIdx]);
            }
        }

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->patch(Endpoint::bind(Endpoint::GUILD, $this->id), ['features' => array_values($setFeatures)], $headers)->then(function ($response) {
            $this->features = $response->features;

            return $this;
        });
    }

    /**
     * @inheritDoc
     *
     * @link https://docs.discord.com/developers/resources/guild#create-guild-json-params
     */
    #[\Override]
    public function getCreatableAttributes(): array
    {
        return [
            'name' => $this->name,
        ] + $this->makeOptionalAttributes([
            'icon' => $this->attributes['icon'] ?? null,
            'verification_level' => $this->verification_level,
            'default_message_notifications' => $this->default_message_notifications,
            'explicit_content_filter' => $this->explicit_content_filter,
            'roles' => array_values(array_map(fn (Role $role) => $role->getCreatableAttributes(), $this->roles->jsonSerialize())),
            'channels' => array_values(array_map(fn (Channel $channel) => $channel->getCreatableAttributes(), $this->channels->jsonSerialize())),
            'afk_channel_id' => $this->afk_channel_id,
            'afk_timeout' => $this->afk_timeout,
            'system_channel_id' => $this->system_channel_id,
            'system_channel_flags' => $this->system_channel_flags,
        ]);
    }

    /**
     * @inheritDoc
     *
     * @link https://docs.discord.com/developers/resources/guild#modify-guild-json-params
     */
    #[\Override]
    public function getUpdatableAttributes(): array
    {
        return $this->makeOptionalAttributes([
            'name' => $this->name,
            'verification_level' => $this->verification_level,
            'default_message_notifications' => $this->default_message_notifications,
            'explicit_content_filter' => $this->explicit_content_filter,
            'afk_channel_id' => $this->afk_channel_id,
            'afk_timeout' => $this->afk_timeout,
            'icon' => $this->attributes['icon'] ?? null,
            'splash' => $this->splash_hash,
            'discovery_splash' => $this->attributes['discovery_splash'] ?? null,
            'banner' => $this->attributes['banner'] ?? null,
            'system_channel_id' => $this->system_channel_id,
            'system_channel_flags' => $this->system_channel_flags,
            'rules_channel_id' => $this->rules_channel_id,
            'public_updates_channel_id' => $this->public_updates_channel_id,
            'preferred_locale' => $this->preferred_locale,
            'description' => $this->description,
            'premium_progress_bar_enabled' => $this->premium_progress_bar_enabled,
            'safety_alerts_channel_id' => $this->safety_alerts_channel_id,
        ]);
    }

    /**
     * Gets the originating repository of the part.
     *
     * @since 10.42.0
     *
     * @throws \Exception If the part does not have an originating repository.
     *
     * @return GuildRepository The repository.
     */
    #[\Override]
    public function getRepository(): GuildRepository
    {
        return $this->discord->guilds;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function save(?string $reason = null): PromiseInterface
    {
        if ($botperms = $this->getBotPermissions()) {
            if (! $botperms->manage_guild) {
                return reject(new NoPermissionsException("You do not have permission to save changes to the guild {$this->id}."));
            }
        }

        return $this->getRepository()->save($this, $reason);
    }

    /**
     * Returns the timestamp of when the guild was created.
     *
     * @return ?float
     */
    public function createdTimestamp()
    {
        return \Discord\getSnowflakeTimestamp($this->id);
    }
}
