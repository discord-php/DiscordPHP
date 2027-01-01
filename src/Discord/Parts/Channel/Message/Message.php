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

namespace Discord\Parts\Channel\Message;

use Carbon\Carbon;
use Discord\Builders\MessageBuilder;
use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Channel\Message\Embed\Embed;
use Discord\Parts\Guild\Emoji;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Application\Application;
use Discord\Parts\Part;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\User;
use Discord\Parts\WebSockets\MessageReaction;
use Discord\WebSockets\Event;
use Discord\Http\Endpoint;
use Discord\Http\Exceptions\NoPermissionsException;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Sticker;
use Discord\Parts\Interactions\Request\Resolved;
use Discord\Parts\Channel\Thread\Thread;
use Discord\Parts\WebSockets\MessageInteraction;
use Discord\Repository\Channel\MessageRepository;
use Discord\Repository\Channel\ReactionRepository;
use Discord\Repository\Channel\WebhookMessageRepository;
use React\EventLoop\TimerInterface;
use React\Promise\Deferred;
use React\Promise\PromiseInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\DM;
use Discord\Parts\Channel\Message\Poll\Poll;

use function React\Promise\reject;

/**
 * A message which is posted to a Discord text channel.
 *
 * @link https://docs.discord.com/developers/resources/message#message-object
 *
 * @since 2.0.0
 *
 * @property      string                                                   $id                              The unique identifier of the message.
 * @property      string                                                   $channel_id                      The unique identifier of the channel that the message was sent in.
 * @property-read Channel|Thread                                           $channel                         The channel that the message was sent in.
 * @property      int|null                                                 $channel_type                    The type of channel the message was sent in.
 * @property      User|null                                                $author                          The author of the message. Will be a webhook if sent from one.
 * @property-read string|null                                              $user_id                         The user id of the author.
 * @property      User|null                                                $actor                           The user who performed the action the message records, when Discord sends one.
 * @property      string                                                   $content                         The content of the message if it is a normal message.
 * @property      Carbon                                                   $timestamp                       A timestamp of when the message was sent.
 * @property      ?Carbon|null                                             $edited_timestamp                A timestamp of when the message was edited, or null.
 * @property      bool                                                     $tts                             Whether the message was sent as a text-to-speech message.
 * @property      bool                                                     $mention_everyone                Whether the message contained an @everyone mention.
 * @property      ExCollectionInterface<User>|User[]                       $mentions                        A collection of the users mentioned in the message.
 * @property      ExCollectionInterface<?Role>|array<string, ?Role>        $mention_roles                   A collection of roles that were mentioned in the message.
 * @property      ExCollectionInterface<Channel>|Channel[]                 $mention_channels                Collection of mentioned channels.
 * @property      ExCollectionInterface<Attachment>|Attachment[]           $attachments                     Collection of attachment objects. This will be empty if the message has the `IS_COMPONENTS_V2` flag (`1 << 15`) set and attachments will instead be included within the `components` field.
 * @property      ExCollectionInterface<Embed>|Embed[]                     $embeds                          A collection of embed objects.
 * @property      string|null                                              $nonce                           A randomly generated string that provides verification for the client. Not required.
 * @property      bool                                                     $pinned                          Whether the message is pinned to the channel.
 * @property      string|null                                              $webhook_id                      ID of the webhook that made the message, if any.
 * @property      int                                                      $type                            The type of message.
 * @property      Activity|null                                            $activity                        Current message activity. Sent with Rich Presence-related chat embeds.
 * @property      Application|null                                         $application                     Application of message. Sent with Rich Presence-related chat embeds.
 * @property      string|null                                              $application_id                  If the message is a response to an Interaction, this is the id of the interaction's application.
 * @property      int|null                                                 $flags                           Message flags.
 * @property      MessageReference|null                                    $message_reference               Message that is referenced by this message. Data showing the source of a crosspost, channel follow add, pin, or reply message.
 * @property-read MessageSnapshot|null                                     $message_snapshot                The first message associated with the `message_reference`. This is a minimal subset of fields in a message (e.g. `author` is excluded.).
 * @property      ExCollectionInterface<MessageSnapshot>|MessageSnapshot[] $message_snapshots               The messages associated with the `message_reference`. This is a minimal subset of fields in a message (e.g. `author` is excluded.).
 * @property      ?Message|null                                            $referenced_message              The referenced message, if available.
 * @property      MessageInteractionMetadata|null                          $interaction_metadata            Sent if the message is sent as a result of an interaction.
 * @property      MessageInteraction|null                                  $interaction                     Sent if the message is a response to an Interaction.
 * @property      Thread|null                                              $thread                          The thread that was started from this message, includes thread member object.
 * @property      ExCollectionInterface<Component>|Component[]             $components                      Sent if the message contains components like buttons, action rows, or other interactive components.
 * @property      ExCollectionInterface<Sticker>|Sticker[]                 $sticker_items                   Stickers attached to the message.
 * @property      int|null                                                 $position                        A generally increasing integer (there may be gaps or duplicates) that represents the approximate position of the message in a thread, it can be used to estimate the relative position of the message in a thread in company with `total_message_sent` on parent thread.
 * @property      RoleSubscriptionData|null                                $role_subscription_data          Data of the role subscription purchase or renewal that prompted this `ROLE_SUBSCRIPTION_PURCHASE` message.
 * @property      Resolved|null                                            $resolved                        Data for users, members, channels, and roles in the message's auto-populated select menus
 * @property      Poll|null                                                $poll                            The poll attached to the message.
 * @property      MessageCall|null                                         $call                            The call associated with the message.
 * @property      SharedClientTheme|null                                   $shared_client_theme             The custom client-side theme shared via the message.
 * @property      string|null                                              $forward_source_author_id        The ID of the author of the message this message forwards, in guild message search results.
 * @property      int|null                                                 $author_restriction_count        The number of restrictions on the message's author, in guild message search results.
 * @property      int|null                                                 $source_author_restriction_count The number of restrictions on the forwarded message's author, in guild message search results.
 *
 * @property-read bool $crossposted                            Message has been crossposted.
 * @property-read bool $is_crosspost                           Message is a crosspost from another channel.
 * @property-read bool $suppress_embeds                        Do not include embeds when serializing message.
 * @property-read bool $source_message_deleted                 Source message for this message has been deleted.
 * @property-read bool $urgent                                 Message is urgent.
 * @property-read bool $has_thread                             Whether this message has an associated thread, with the same id as the message.
 * @property-read bool $ephemeral                              Whether this message is only visible to the user who invoked the Interaction.
 * @property-read bool $loading                                Whether this message is an Interaction Response and the bot is "thinking".
 * @property-read bool $failed_to_mention_some_roles_in_thread This message failed to mention some roles and add their members to the thread.
 * @property-read bool $suppress_notifications                 This message will not trigger push and desktop notifications.
 *
 * @property      string|null $guild_id The unique identifier of the guild that the channel the message was sent in belongs to.
 * @property-read Guild|null  $guild    The guild that the message was sent in.
 * @property      Member|null $member   The member that sent this message, or null if it was in a private message.
 * @property-read string|null $link     Returns a link to the message.
 *
 * @property ReactionRepository $reactions Collection of reactions on the message.
 *
 * @phpstan-property ExCollectionInterface<User>            $mentions
 * @phpstan-property ExCollectionInterface<Channel>         $mention_channels
 * @phpstan-property ExCollectionInterface<Attachment>      $attachments
 * @phpstan-property ExCollectionInterface<Embed>           $embeds
 * @phpstan-property ExCollectionInterface<MessageSnapshot> $message_snapshots
 * @phpstan-property ExCollectionInterface<Component>       $components
 * @phpstan-property ExCollectionInterface<Sticker>         $sticker_items
 * @phpstan-property ExCollectionInterface<?Role>           $mention_roles
 */
class Message extends Part
{
    public const int TYPE_DEFAULT = 0;
    public const int TYPE_RECIPIENT_ADD = 1;
    public const int TYPE_RECIPIENT_REMOVE = 2;
    public const int TYPE_CALL = 3;
    public const int TYPE_CHANNEL_NAME_CHANGE = 4;
    public const int TYPE_CHANNEL_ICON_CHANGE = 5;
    public const int TYPE_CHANNEL_PINNED_MESSAGE = 6;
    public const int TYPE_USER_JOIN = 7;
    public const int TYPE_GUILD_BOOST = 8;
    public const int TYPE_GUILD_BOOST_TIER_1 = 9;
    public const int TYPE_GUILD_BOOST_TIER_2 = 10;
    public const int TYPE_GUILD_BOOST_TIER_3 = 11;
    public const int TYPE_CHANNEL_FOLLOW_ADD = 12;
    public const int TYPE_GUILD_DISCOVERY_DISQUALIFIED = 14;
    public const int TYPE_GUILD_DISCOVERY_REQUALIFIED = 15;
    public const int TYPE_GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING = 16;
    public const int TYPE_GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING = 17;
    public const int TYPE_THREAD_CREATED = 18;
    public const int TYPE_REPLY = 19;
    public const int TYPE_CHAT_INPUT_COMMAND = 20;
    public const int TYPE_THREAD_STARTER_MESSAGE = 21;
    public const int TYPE_GUILD_INVITE_REMINDER = 22;
    public const int TYPE_CONTEXT_MENU_COMMAND = 23;
    public const int TYPE_AUTO_MODERATION_ACTION = 24;
    public const int TYPE_ROLE_SUBSCRIPTION_PURCHASE = 25;
    public const int TYPE_INTERACTION_PREMIUM_UPSELL = 26;
    public const int TYPE_STAGE_START = 27;
    public const int TYPE_STAGE_END = 28;
    public const int TYPE_STAGE_SPEAKER = 29;
    public const int TYPE_STAGE_TOPIC = 31;
    public const int TYPE_GUILD_APPLICATION_PREMIUM_SUBSCRIPTION = 32;
    public const int TYPE_GUILD_INCIDENT_ALERT_MODE_ENABLED = 36;
    public const int TYPE_GUILD_INCIDENT_ALERT_MODE_DISABLED = 37;
    public const int TYPE_GUILD_INCIDENT_REPORT_RAID = 38;
    public const int TYPE_GUILD_INCIDENT_REPORT_FALSE_ALARM = 39;
    public const int TYPE_PURCHASE_NOTIFICATION = 44;
    public const int TYPE_POLL_RESULT = 46;
    public const int TYPE_EMOJI_ADDED = 63;
    public const int TYPE_PREMIUM_GROUP_INVITE = 64;

    /** @deprecated 7.1.0 Use `Message::TYPE_USER_JOIN` */
    #[\Deprecated(message: 'Use `Message::TYPE_USER_JOIN`', since: '7.1.0')]
    public const int GUILD_MEMBER_JOIN = self::TYPE_USER_JOIN;
    /** @deprecated 7.1.0 Use `Message::TYPE_GUILD_BOOST` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_BOOST`', since: '7.1.0')]
    public const int USER_PREMIUM_GUILD_SUBSCRIPTION = self::TYPE_GUILD_BOOST;
    /** @deprecated 7.1.0 Use `Message::TYPE_GUILD_BOOST_TIER_1` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_BOOST_TIER_1`', since: '7.1.0')]
    public const int USER_PREMIUM_GUILD_SUBSCRIPTION_TIER_1 = self::TYPE_GUILD_BOOST_TIER_1;
    /** @deprecated 7.1.0 Use `Message::TYPE_GUILD_BOOST_TIER_2` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_BOOST_TIER_2`', since: '7.1.0')]
    public const int USER_PREMIUM_GUILD_SUBSCRIPTION_TIER_2 = self::TYPE_GUILD_BOOST_TIER_2;
    /** @deprecated 7.1.0 Use `Message::TYPE_GUILD_BOOST_TIER_3` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_BOOST_TIER_3`', since: '7.1.0')]
    public const int USER_PREMIUM_GUILD_SUBSCRIPTION_TIER_3 = self::TYPE_GUILD_BOOST_TIER_3;
    /** @deprecated 10.0.0 Use `Message::TYPE_DEFAULT` */
    #[\Deprecated(message: 'Use `Message::TYPE_DEFAULT`', since: '10.0.0')]
    public const int TYPE_NORMAL = self::TYPE_DEFAULT;
    /** @deprecated 10.0.0 Use `Message::TYPE_RECIPIENT_ADD` */
    #[\Deprecated(message: 'Use `Message::TYPE_RECIPIENT_ADD`', since: '10.0.0')]
    public const int TYPE_USER_ADDED = self::TYPE_RECIPIENT_ADD;
    /** @deprecated 10.0.0 Use `Message::TYPE_RECIPIENT_REMOVE` */
    #[\Deprecated(message: 'Use `Message::TYPE_RECIPIENT_REMOVE`', since: '10.0.0')]
    public const int TYPE_USER_REMOVED = self::TYPE_RECIPIENT_REMOVE;
    /** @deprecated 10.0.0 Use `Message::TYPE_CHANNEL_PINNED_MESSAGE` */
    #[\Deprecated(message: 'Use `Message::TYPE_CHANNEL_PINNED_MESSAGE`', since: '10.0.0')]
    public const int CHANNEL_PINNED_MESSAGE = self::TYPE_CHANNEL_PINNED_MESSAGE;
    /** @deprecated 10.0.0 Use `Message::TYPE_CHANNEL_FOLLOW_ADD` */
    #[\Deprecated(message: 'Use `Message::TYPE_CHANNEL_FOLLOW_ADD`', since: '10.0.0')]
    public const int CHANNEL_FOLLOW_ADD = self::TYPE_CHANNEL_FOLLOW_ADD;
    /** @deprecated 10.0.0 Use `Message::TYPE_GUILD_DISCOVERY_DISQUALIFIED` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_DISCOVERY_DISQUALIFIED`', since: '10.0.0')]
    public const int GUILD_DISCOVERY_DISQUALIFIED = self::TYPE_GUILD_DISCOVERY_DISQUALIFIED;
    /** @deprecated 10.0.0 Use `Message::TYPE_GUILD_DISCOVERY_REQUALIFIED` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_DISCOVERY_REQUALIFIED`', since: '10.0.0')]
    public const int GUILD_DISCOVERY_REQUALIFIED = self::TYPE_GUILD_DISCOVERY_REQUALIFIED;
    /** @deprecated 10.0.0 Use `Message::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING`', since: '10.0.0')]
    public const int GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING = self::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING;
    /** @deprecated 10.0.0 Use `Message::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING` */
    #[\Deprecated(message: 'Use `Message::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING`', since: '10.0.0')]
    public const int GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING = self::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING;
    /** @deprecated 10.0.0 Use `Message::TYPE_CHAT_INPUT_COMMAND` */
    #[\Deprecated(message: 'Use `Message::TYPE_CHAT_INPUT_COMMAND`', since: '10.0.0')]
    public const int TYPE_APPLICATION_COMMAND = self::TYPE_CHAT_INPUT_COMMAND;

    public const int REACT_DELETE_ALL = 0;
    public const int REACT_DELETE_ME = 1;
    public const int REACT_DELETE_ID = 2;
    public const int REACT_DELETE_EMOJI = 3;

    /** A standard reference used by replies. */
    public const int REFERENCE_DEFAULT = 0;
    /** Reference used to point to a message at a point in time. */
    public const int REFERENCE_FORWARD = 1;

    /** This message has been published to subscribed channels (via Channel Following). */
    public const int FLAG_CROSSPOSTED = (1 << 0);
    /** This message originated from a message in another channel (via Channel Following). */
    public const int FLAG_IS_CROSSPOST = (1 << 1);
    /** @deprecated Use `Message::FLAG_SUPPRESS_EMBEDS` instead. */
    #[\Deprecated(message: 'Use `Message::FLAG_SUPPRESS_EMBEDS` instead.')]
    public const int FLAG_SUPPRESS_EMBED = (1 << 2);
    /** Do not include any embeds when serializing this message. */
    public const int FLAG_SUPPRESS_EMBEDS = (1 << 2);
    /** The source message for this crosspost has been deleted (via Channel Following). */
    public const int FLAG_SOURCE_MESSAGE_DELETED = (1 << 3);
    /** This message came from the urgent message system. */
    public const int FLAG_URGENT = (1 << 4);
    /** This message has an associated thread, with the same id as the message. */
    public const int FLAG_HAS_THREAD = (1 << 5);
    /** This message is only visible to the user who invoked the Interaction. */
    public const int FLAG_EPHEMERAL = (1 << 6);
    /** This message is an Interaction Response and the bot is "thinking". */
    public const int FLAG_LOADING = (1 << 7);
    /** This message failed to mention some roles and add their members to the thread. */
    public const int FLAG_FAILED_TO_MENTION_SOME_ROLES_IN_THREAD = (1 << 8);
    /** This message will not trigger push and desktop notifications. */
    public const int FLAG_SUPPRESS_NOTIFICATIONS = (1 << 12);
    /** This message is a voice message. */
    public const int FLAG_IS_VOICE_MESSAGE = (1 << 13);
    /** This message has a snapshot (via Message Forwarding). */
    public const int FLAG_HAS_SNAPSHOT = (1 << 14);
    /** @deprecated Use `Message::FLAG_IS_COMPONENTS_V2` instead. */
    #[\Deprecated(message: 'Use `Message::FLAG_IS_COMPONENTS_V2` instead.')]
    public const int FLAG_IS_V2_COMPONENTS = (1 << 15);
    /** Allows you to create fully component-driven messages. Once a message has been sent with this flag, it can't be removed from that message. */
    public const int FLAG_IS_COMPONENTS_V2 = (1 << 15);

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'channel_id',
        'channel_type',
        'author',
        'actor',
        'content',
        'timestamp',
        'edited_timestamp',
        'tts',
        'mention_everyone',
        'mentions',
        'mention_roles',
        'mention_channels',
        'attachments',
        'embeds',
        'nonce',
        'pinned',
        'webhook_id',
        'type',
        'activity',
        'application',
        'application_id',
        'flags',
        'message_reference',
        'message_snapshot',
        'message_snapshots',
        'referenced_message',
        'interaction_metadata',
        'interaction',
        'thread',
        'components',
        'sticker_items',
        'position',
        'role_subscription_data',
        'resolved',
        'poll',
        'call',
        'forward_source_author_id',
        'author_restriction_count',
        'source_author_restriction_count',
        // @internal
        'guild_id',
        'member',

        // repositories
        'reactions',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $repositories = [
        'reactions' => ReactionRepository::class,
    ];

    /**
     * Gets the crossposted attribute.
     *
     * @return bool
     */
    protected function getCrosspostedAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_CROSSPOSTED);
    }

    /**
     * Gets the is_crosspost attribute.
     *
     * @return bool
     */
    protected function getIsCrosspostAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_IS_CROSSPOST);
    }

    /**
     * Gets the suppress_embeds attribute.
     *
     * @return bool
     */
    protected function getSuppressEmbedsAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_SUPPRESS_EMBEDS);
    }

    /**
     * Gets the source_message_deleted attribute.
     *
     * @return bool
     */
    protected function getSourceMessageDeletedAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_SOURCE_MESSAGE_DELETED);
    }

    /**
     * Gets the urgent attribute.
     *
     * @return bool
     */
    protected function getUrgentAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_URGENT);
    }

    /**
     * Gets the has thread attribute.
     *
     * @return bool
     */
    protected function getHasThreadAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_HAS_THREAD);
    }

    /**
     * Gets the ephemeral attribute.
     *
     * @return bool
     */
    protected function getEphemeralAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_EPHEMERAL);
    }

    /**
     * Gets the loading attribute.
     *
     * @return bool
     */
    protected function getLoadingAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_LOADING);
    }

    /**
     * Gets the failed to mention some roles in thread attribute.
     *
     * @return bool
     */
    protected function getFailedToMentionSomeRolesInThreadAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_FAILED_TO_MENTION_SOME_ROLES_IN_THREAD);
    }

    /**
     * Gets the suppress notification attribute.
     *
     * @return bool
     */
    protected function getSuppressNotificationsAttribute(): bool
    {
        return (bool) ($this->flags & self::FLAG_SUPPRESS_NOTIFICATIONS);
    }

    /**
     * Gets the mention_channels attribute.
     *
     * @return ExCollectionInterface<Channel>|Channel[]
     */
    protected function getMentionChannelsAttribute(): ExCollectionInterface
    {
        /** @var ExCollectionInterface<Channel> $collection */
        $collection = $this->discord->getCollectionClass()::for(Channel::class);

        if (preg_match_all('/<#([0-9]*)>/', $this->content, $matches)) {
            foreach ($matches[1] as $channelId) {
                if ($channel = $this->discord->getChannel($channelId)) {
                    $collection->pushItem($channel);
                }
            }
        }

        foreach ($this->attributes['mention_channels'] ?? [] as $mention_channel) {
            $collection->pushItem($this->discord->getChannel($mention_channel->id) ?? $this->factory->part(Channel::class, (array) $mention_channel, true));
        }

        return $collection;
    }

    /**
     * Returns any attached files.
     *
     * @return ExCollectionInterface<Attachment>|Attachment[] Attachment objects.
     */
    protected function getAttachmentsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('attachments', Attachment::class);
    }

    /**
     * Sets the reactions attribute.
     *
     * @param ?array $reactions
     */
    protected function setReactionsAttribute(?array $reactions): void
    {
        $keepReactions = [];
        foreach ($reactions ?? [] as $reaction) {
            $keepReactions[] = $reactionKey = $reaction->emoji->id ?? $reaction->emoji->name;
            $reaction = (array) $reaction;
            /** @var ?Reaction */
            if ($reactionPart = $this->reactions->offsetGet($reactionKey)) {
                $reactionPart->fill($reaction);
            } else {
                /** @var Reaction */
                $reactionPart = $this->reactions->create($reaction, $this->created);
                $reactionPart->created = &$this->created;
            }
            $this->reactions->pushItem($reactionPart);
        }

        $oldReactions = [];
        if (! empty($this->attributes['reactions'])) {
            foreach ($this->attributes['reactions'] as $oldReaction) {
                $oldReactions[] = $oldReaction->emoji->id ?? $oldReaction->emoji->name;
            }
            if ($clean = array_diff($oldReactions, $keepReactions)) {
                $this->reactions->cache->deleteMultiple($clean);
            }
        }

        $this->attributes['reactions'] = $reactions;
    }

    /**
     * Returns the channel attribute.
     *
     * @return Channel|Thread The channel or thread the message was sent in.
     */
    protected function getChannelAttribute(): Part
    {
        if ($guild = $this->guild) {
            $channels = $guild->channels;
            if ($channel = $channels->get('id', $this->channel_id)) {
                return $channel;
            }

            foreach ($channels as $parent) {
                if ($thread = $parent->threads->get('id', $this->channel_id)) {
                    return $thread;
                }
            }
        }

        if ($channel = $this->discord->private_channels->get('id', $this->channel_id)) {
            return $channel;
        }

        return $this->factory->part(DM::class, [
            'id' => $this->channel_id,
            'type' => Channel::TYPE_DM,
            'recipients' => [$this->author],
        ], true);
    }

    /**
     * Returns the thread that was started from this message, includes thread member object.
     *
     * @since 10.0.0 This only returns a thread that was started on this message, not the thread of the message.
     * @since 7.0.0
     *
     * @return Thread|null
     */
    protected function getThreadAttribute(): ?Thread
    {
        if (! isset($this->attributes['thread'])) {
            return null;
        }

        $thread = null;
        if ($guild = $this->guild) {
            if ($channel = $guild->channels->get('id', $this->attributes['thread']->parent_id)) {
                if ($thread = $channel->threads->get('id', $this->channel_id)) {
                    return $thread;
                }
                $thread = $channel->threads->create($this->attributes['thread'], $channel->created);
                $thread->created = &$channel->created;
                $channel->threads->pushItem($thread);
            }
        }

        return $thread;
    }

    /**
     * Returns the guild which the channel that the message was sent in belongs to.
     *
     * @return Guild|null
     */
    protected function getGuildAttribute(): ?Guild
    {
        if ($guild = $this->discord->guilds->get('id', $this->guild_id)) {
            return $guild;
        }

        // Workaround for Channel::sendMessage() no guild_id
        if ($this->channel_id) {
            return $this->discord->guilds->find(fn (Guild $guild) => $guild->channels->offsetExists($this->channel_id));
        }

        return null;
    }

    /**
     * Returns the mention_roles attribute.
     *
     * @return ExCollectionInterface<?Role>|array<string, ?Role> The roles that were mentioned. Null role only contains the ID as the key in the collection.
     */
    protected function getMentionRolesAttribute(): ExCollectionInterface
    {
        /** @var ExCollectionInterface $roles */
        $roles = new ($this->discord->getCollectionClass());

        if (empty($this->attributes['mention_roles'])) {
            return $roles;
        }

        /** @var array<string> */
        $mention_roles = $this->attributes['mention_roles'];

        if ($guild = $this->guild) {
            foreach ($mention_roles as $roleId) {
                $roles->set($roleId, $guild->roles->get('id', $roleId));
            }
        } else {
            foreach ($mention_roles as $roleId) {
                $roles->set($roleId, null);
            }
        }

        return $roles;
    }

    /**
     * Returns the mention attribute.
     *
     * @return ExCollectionInterface<User>|User[] The users that were mentioned.
     */
    protected function getMentionsAttribute(): ExCollectionInterface
    {
        /** @var ExCollectionInterface<User> $users */
        $users = $this->discord->getCollectionClass()::for(User::class);

        foreach ($this->attributes['mentions'] ?? [] as $mention) {
            $users->pushItem($this->discord->users->get('id', $mention->id) ?? $this->factory->part(User::class, (array) $mention, true));
        }

        return $users;
    }

    /**
     * Returns the `user_id` attribute.
     *
     * @return string|null
     */
    protected function getUserIdAttribute(): ?string
    {
        return $this->attributes['author']->id ?? null;
    }

    /**
     * Returns the author attribute.
     *
     * @return User|null The author of the message.
     */
    protected function getAuthorAttribute(): ?User
    {
        if (! isset($this->attributes['author'])) {
            return null;
        }

        if ($user = $this->discord->users->get('id', $this->attributes['author']->id)) {
            return $user;
        }

        return $this->attributePartHelper('author', User::class);
    }

    /**
     * Returns the actor attribute.
     *
     * @return User|null The user who performed the action the message records.
     *
     * @since 10.67.0
     */
    protected function getActorAttribute(): ?User
    {
        if (! isset($this->attributes['actor'])) {
            return null;
        }

        if ($user = $this->discord->users->get('id', $this->attributes['actor']->id)) {
            return $user;
        }

        return $this->attributePartHelper('actor', User::class);
    }

    /**
     * Returns the member attribute.
     *
     * @return Member|null The member that sent the message, or null if it was in a private message.
     */
    protected function getMemberAttribute(): ?Member
    {
        if ($guild = $this->guild) {
            if ($member = $guild->members->get('id', $this->attributes['author']->id)) {
                return $member;
            }
        }

        if (isset($this->attributes['member'])) {
            return $this->factory->part(Member::class, array_merge((array) $this->attributes['member'], [
                'user' => $this->attributes['author'],
                'guild_id' => $this->guild_id,
            ]), true);
        }

        return null;
    }

    /**
     * Returns the embed attribute.
     *
     * @return ExCollectionInterface<Embed>|Embed[] A collection of embeds.
     */
    protected function getEmbedsAttribute(): ExCollectionInterface
    {
        return $this->attributeTypedCollectionHelper(Embed::class, 'embeds');
    }

    /**
     * Returns the activity sent with Rich Presence-related chat embeds.
     */
    protected function getActivityAttribute(): ?Activity
    {
        return $this->attributePartHelper('activity', Activity::class);
    }

    /**
     * Returns the application sent with Rich Presence-related chat embeds.
     */
    protected function getApplicationAttribute(): ?Application
    {
        return $this->attributePartHelper('application', Application::class);
    }

    /**
     * Returns the interaction_metadata attribute, if present.
     * Contains metadata about the interaction that caused this message.
     *
     * @return MessageInteractionMetadata|null
     */
    protected function getInteractionMetadataAttribute(): ?MessageInteractionMetadata
    {
        return $this->attributePartHelper('interaction_metadata', MessageInteractionMetadata::class, ['guild_id' => $this->guild_id, 'channel_id' => $this->channel_id]);
    }

    /**
     * Gets the interaction which triggered the message (application commands).
     *
     * @return MessageInteraction|null
     */
    protected function getInteractionAttribute(): ?MessageInteraction
    {
        return $this->attributePartHelper('interaction', MessageInteraction::class, ['guild_id' => $this->guild_id]);
    }

    /**
     * Gets the referenced message. Discord sends explicit null for a deleted reference or a
     * thread starter that is unavailable to the requester. An omitted field still allows a cache lookup.
     *
     * @return Message|null
     */
    protected function getReferencedMessageAttribute(): ?Message
    {
        if (array_key_exists('referenced_message', $this->attributes) && $this->attributes['referenced_message'] === null) {
            return null;
        }

        // try to get the message from the relevant repository
        // otherwise, if message is present in payload, create it
        // otherwise, return null
        if ($reference = $this->attributes['message_reference'] ?? null) {
            if (isset($reference->message_id, $reference->channel_id)) {
                $channel = null;

                if (isset($reference->guild_id) && $guild = $this->discord->guilds->get('id', $reference->guild_id)) {
                    $channel = $guild->channels->get('id', $reference->channel_id);
                }

                if (! $channel && ! isset($this->attributes['referenced_message'])) {
                    $channel = $this->discord->private_channels->get('id', $reference->channel_id);
                }

                if ($channel) {
                    if ($message = $channel->messages->get('id', $reference->message_id)) {
                        return $message;
                    }
                }
            }
        }

        return $this->attributePartHelper('referenced_message', self::class);
    }

    /**
     * Gets the `message_reference` attribute.
     *
     * @return ?MessageReference
     */
    protected function getMessageReferenceAttribute(): ?MessageReference
    {
        return $this->attributePartHelper('message_reference', MessageReference::class);
    }

    /**
     * Returns the message_snapshot attribute, if present.
     * For forwarded messages, this contains a snapshot of the original message.
     *
     * @return Message|null
     *
     * @deprecated Use `getMessageSnapshotsAttribute()`.
     */
    protected function getMessageSnapshotAttribute(): ?Message
    {
        // Only process if message_snapshot is present and is an array/object
        if (! isset($this->attributes['message_snapshot'])) {
            return null;
        }

        $snapshot = $this->attributes['message_snapshot'];

        // Discord currently only supports a single snapshot
        if (is_array($snapshot) && isset($snapshot[0])) {
            $snapshot = $snapshot[0];
        }

        // The snapshot is a minimal message object, author is excluded
        return $this->factory->part(
            Message::class,
            (array) $snapshot,
            true
        );
    }

    /**
     * Returns the message_snapshot attribute, if present.
     * For forwarded messages, this contains a snapshot of the original message.
     *
     * @return ExCollectionInterface<MessageSnapshot>|MessageSnapshot[]
     */
    protected function getMessageSnapshotsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('message_snapshots', MessageSnapshot::class);
    }

    /**
     * Returns the timestamp attribute.
     *
     * @return Carbon|null The time that the message was sent.
     *
     * @throws \Exception
     */
    protected function getTimestampAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('timestamp');
    }

    /**
     * Returns the edited_timestamp attribute.
     *
     * @return Carbon|null The time that the message was edited.
     *
     * @throws \Exception
     */
    protected function getEditedTimestampAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('edited_timestamp');
    }

    /**
     * Returns the components attribute.
     *
     * @return ExCollectionInterface<Component>|Component[]
     */
    protected function getComponentsAttribute(): ExCollectionInterface
    {
        return $this->attributeTypedCollectionHelper(Component::class, 'components');
    }

    /**
     * Returns the sticker_items attribute.
     *
     * @return ExCollectionInterface<Sticker>|Sticker[] Partial stickers.
     */
    protected function getStickerItemsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('sticker_items', Sticker::class);
    }

    /**
     * Returns the role_subscription_data attribute.
     *
     * @return RoleSubscriptionData|null Role subscription data.
     */
    protected function getRoleSubscriptionDataAttribute(): ?RoleSubscriptionData
    {
        return $this->attributePartHelper('role_subscription_data', RoleSubscriptionData::class);
    }

    /**
     * Returns the resolved attribute.
     *
     * @return Resolved|null
     */
    protected function getResolvedAttribute(): ?Resolved
    {
        return $this->attributePartHelper('resolved', Resolved::class, ['guild_id' => $this->guild_id]);
    }

    /**
     * Returns the poll attribute.
     *
     * @return Poll|null
     */
    protected function getPollAttribute(): ?Poll
    {
        return $this->attributePartHelper('poll', Poll::class, ['channel_id' => $this->channel_id, 'message_id' => $this->id]);
    }

    /**
     * Returns the call attribute.
     *
     * @return MessageCall|null
     */
    protected function getCallAttribute(): ?MessageCall
    {
        return $this->attributePartHelper('call', MessageCall::class);
    }

    /**
     * Returns the shared_client_theme attribute.
     *
     * @return SharedClientTheme|null
     */
    protected function getSharedClientThemeAttribute(): ?SharedClientTheme
    {
        return $this->attributePartHelper('shared_client_theme', SharedClientTheme::class);
    }

    /**
     * Returns the message link attribute.
     *
     * @return string|null
     */
    public function getLinkAttribute(): ?string
    {
        if ($this->id && $this->channel_id) {
            return 'https://discord.com/channels/'.($this->guild_id ?? '@me').'/'.$this->channel_id.'/'.$this->id;
        }

        return null;
    }

    /**
     * Starts a public thread from the message.
     *
     * @link https://docs.discord.com/developers/resources/channel#start-thread-from-message
     *
     * @param array       $options                          Thread params.
     * @param string      $options['name']                  The name of the thread.
     * @param int|null    $options['auto_archive_duration'] The thread will stop showing in the channel list after `auto_archive_duration` minutes of inactivity, can be set to: of 60, 1440, 4320, 10080.
     * @param ?int|null   $options['rate_limit_per_user']   Amount of seconds a user has to wait before sending another message (0-21600).
     * @param string|null $reason                           Reason for Audit Log.
     *
     * @throws \RuntimeException      Channel type is not guild text or announcement.
     * @throws NoPermissionsException Missing create_public_threads permission to create or manage_threads permission to set rate_limit_per_user.
     *
     * @return PromiseInterface<Thread>
     *
     * @since 10.0.0 Arguments for `$name` and `$auto_archive_duration` are now inside `$options`
     */
    public function startThread(array|string $options, string|null|int $reason = null, ?string $_reason = null): PromiseInterface
    {
        // Old v7 signature
        if (is_string($options)) {
            $options = [
                'name' => $options,
            ];
            if (! is_string($reason)) {
                $options['auto_archive_duration'] = $reason ?? 1440;
            }
            $reason = $_reason;
        }

        $resolver = new OptionsResolver();
        $resolver
            ->setDefined([
                'name',
                'auto_archive_duration',
                'rate_limit_per_user',
            ])
            ->setAllowedTypes('name', 'string')
            ->setAllowedTypes('auto_archive_duration', 'int')
            ->setAllowedTypes('rate_limit_per_user', ['null', 'int'])
            ->setAllowedValues('auto_archive_duration', fn ($value) => in_array($value, [60, 1440, 4320, 10080]))
            ->setAllowedValues('rate_limit_per_user', fn ($value) => $value >= 0 && $value <= 21600)
            ->setRequired('name');

        $options = $resolver->resolve($options);

        $channel = $this->channel;
        if ($channel) {
            if (! in_array($channel->type, [Channel::TYPE_GUILD_TEXT, Channel::TYPE_GUILD_ANNOUNCEMENT, null])) {
                return reject(new \RuntimeException('You can only start threads on guild text channels or announcement channels.'));
            }

            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->create_public_threads) {
                return reject(new NoPermissionsException("You do not have permission to create public threads in channel {$this->id}."));
            }

            if (! empty($options['rate_limit_per_user']) && ! $botperms->manage_threads) {
                return reject(new NoPermissionsException("You do not have permission to manage threads in channel {$this->id}."));
            }
        }

        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->post(Endpoint::bind(Endpoint::CHANNEL_MESSAGE_THREADS, $this->channel_id, $this->id), $options, $headers)->then(function ($response) use ($channel) {
            $this->attributes['thread'] ??= $response;
            if ($channel) {
                /** @var ?Thread */
                if ($threadPart = $channel->threads->offsetGet($response->id)) {
                    $threadPart->fill((array) $response);
                } else {
                    /** @var Thread */
                    $threadPart = $channel->threads->create($response, $channel->created);
                    $threadPart->created = &$channel->created;
                }
                $channel->threads->pushItem($threadPart);

                return $threadPart;
            }

            return $this->factory->part(Thread::class, (array) $response, true);
        });
    }

    /**
     * Replies to the message.
     *
     * @link https://docs.discord.com/developers/resources/message#create-message
     *
     * @param string|MessageBuilder $message The reply message.
     *
     * @return PromiseInterface<Message>
     */
    public function reply($message): PromiseInterface
    {
        $channel = $this->channel;

        if ($message instanceof MessageBuilder) {
            return $channel->sendMessage($message->setReplyTo($this));
        }

        return $channel->sendMessage(MessageBuilder::new()
            ->setContent($message)
            ->setReplyTo($this));
    }

    /**
     * Crossposts the message to any following channels (publish announcement).
     *
     * @link https://docs.discord.com/developers/resources/message#crosspost-message
     *
     * @throws \RuntimeException      Message has already been crossposted.
     * @throws NoPermissionsException Missing permission:
     *                                send_messages if this message author is the bot.
     *                                manage_messages if this message author is other user.
     *
     * @return PromiseInterface<Message>
     */
    public function crosspost(): PromiseInterface
    {
        if ($this->crossposted) {
            return reject(new \RuntimeException('This message has already been crossposted.'));
        }

        if ($channel = $this->channel) {
            if ($botperms = $channel->getBotPermissions()) {
                if ($this->user_id === $this->discord->id) {
                    if (! $botperms->send_messages) {
                        return reject(new NoPermissionsException("You do not have permission to crosspost message in channel {$this->id}."));
                    }
                } else {
                    if (! $botperms->manage_messages) {
                        return reject(new NoPermissionsException("You do not have permission to crosspost others message in channel {$this->id}."));
                    }
                }
            }
        }

        return $this->http->post(Endpoint::bind(Endpoint::CHANNEL_CROSSPOST_MESSAGE, $this->channel_id, $this->id))->then(function ($response) {
            $this->flags = $response->flags;

            return $this;
        });
    }

    /**
     * Replies to the message after a delay.
     *
     * @see Message::reply()
     *
     * @param string|MessageBuilder $message Reply message to send after delay.
     * @param int                   $delay   Delay after text will be sent in milliseconds.
     * @param TimerInterface        &$timer  Delay timer passed by reference.
     *
     * @return PromiseInterface<Message>
     */
    public function delayedReply($message, int $delay, &$timer = null): PromiseInterface
    {
        $deferred = new Deferred();

        $timer = $this->discord->getLoop()->addTimer($delay / 1000, function () use ($message, $deferred) {
            $this->reply($message)->then([$deferred, 'resolve'], [$deferred, 'reject']);
        });

        return $deferred->promise();
    }

    /**
     * Deletes the message after a delay.
     *
     * @see Message::deleteMessage()
     *
     * @param int            $delay  Time to delay the delete by, in milliseconds.
     * @param TimerInterface &$timer Delay timer passed by reference.
     *
     * @return PromiseInterface
     */
    public function delayedDelete(int $delay, &$timer = null): PromiseInterface
    {
        $deferred = new Deferred();

        $timer = $this->discord->getLoop()->addTimer($delay / 1000, function () use ($deferred) {
            $this->delete()->then([$deferred, 'resolve'], [$deferred, 'reject']);
        });

        return $deferred->promise();
    }

    /**
     * Reacts to the message.
     *
     * @link https://docs.discord.com/developers/resources/message#create-reaction
     *
     * @param Emoji|string $emoticon The emoticon to react with. (custom: ':michael:251127796439449631')
     *
     * @throws NoPermissionsException Missing read_message_history permission.
     *
     * @return PromiseInterface
     */
    public function react($emoticon): PromiseInterface
    {
        if ($emoticon instanceof Emoji) {
            $emoticon = $emoticon->toReactionString();
        }

        if ($channel = $this->channel) {
            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->read_message_history) {
                return reject(new NoPermissionsException("You do not have permission to read message history in channel {$channel->id}."));
            }
        }

        return $this->http->put(Endpoint::bind(Endpoint::OWN_MESSAGE_REACTION, $this->channel_id, $this->id, urlencode($emoticon)));
    }

    /**
     * Deletes a reaction.
     *
     * @deprecated 10.14.0 Use `Message::deleteAllReactions()`, `Message::deleteOwnReaction()`, `Message::deleteUserReaction()`, or `Message::deleteEmojiReactions()`.
     *
     * @link https://docs.discord.com/developers/resources/message#delete-own-reaction
     * @link https://docs.discord.com/developers/resources/message#delete-user-reaction
     *
     * @param int               $type     The type of deletion to perform.
     * @param Emoji|string|null $emoticon The emoticon to delete (if not all).
     * @param string|null       $id       The user reaction to delete (if not all).
     *
     * @throws \UnexpectedValueException Invalid reaction `$type`.
     * @throws NoPermissionsException    Missing manage_messages permission when deleting others reaction.
     * @throws \DomainException          Missing emoji or user ID when deleting reaction by emoji or user ID.
     *
     * @return PromiseInterface
     */
    #[\Deprecated(message: 'Use `Message::deleteAllReactions()`, `Message::deleteOwnReaction()`, `Message::deleteUserReaction()`, or `Message::deleteEmojiReactions()`.', since: '10.14.0')]
    public function deleteReaction(int $type, $emoticon = null, ?string $id = null): PromiseInterface
    {
        return match ($type) {
            self::REACT_DELETE_ALL => $this->deleteAllReactions(),
            self::REACT_DELETE_ME => $this->deleteOwnReaction($emoticon),
            self::REACT_DELETE_ID => $this->deleteUserReaction($emoticon, $id),
            self::REACT_DELETE_EMOJI => $this->deleteEmojiReactions($emoticon),
            default => reject(new \UnexpectedValueException('Invalid reaction type')),
        };
    }

    /**
     * Deletes all reactions from the message.
     *
     * @since 10.14.0
     *
     * @throws NoPermissionsException Missing manage_messages permission when deleting others reaction.
     *
     * @return PromiseInterface
     */
    public function deleteAllReactions(): PromiseInterface
    {
        if ($channel = $this->channel) {
            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->manage_messages) {
                return reject(new NoPermissionsException("You do not have permission to delete reactions by others in channel {$channel->id}."));
            }
        }

        return $this->http->delete(Endpoint::bind(Endpoint::MESSAGE_REACTION_ALL, $this->channel_id, $this->id));
    }

    /**
     * Deletes the bot's own reaction from the message.
     *
     * @since 10.14.0
     *
     * @param Emoji|string $emoticon
     *
     * @throws \DomainException Missing emoji when deleting own reaction.
     *
     * @return PromiseInterface
     */
    public function deleteOwnReaction($emoticon): PromiseInterface
    {
        if ($emoticon instanceof Emoji) {
            $emoticon = $emoticon->toReactionString();
        } elseif (isset($emoticon)) {
            $emoticon = urlencode($emoticon);
        } else {
            return reject(new \DomainException('You must provide an emoji to delete a reaction by emoji.'));
        }

        return $this->http->delete(Endpoint::bind(Endpoint::OWN_MESSAGE_REACTION, $this->channel_id, $this->id, $emoticon));
    }

    /**
     * Deletes a specific user's reaction from the message.
     *
     * @since 10.14.0
     *
     * @param Emoji|string $emoticon
     * @param string       $user_id
     *
     * @throws \DomainException       Missing emoji or user ID when deleting reaction by user ID.
     * @throws NoPermissionsException Missing manage_messages permission when deleting others reaction.
     *
     * @return PromiseInterface
     */
    public function deleteUserReaction($emoticon, string $user_id): PromiseInterface
    {
        if ($user_id === $this->discord->id) {
            return $this->deleteOwnReaction($emoticon);
        }

        if ($emoticon instanceof Emoji) {
            $emoticon = $emoticon->toReactionString();
        } elseif (isset($emoticon)) {
            $emoticon = urlencode($emoticon);
        } else {
            return reject(new \DomainException('You must provide an emoji to delete a reaction by user.'));
        }

        if (! isset($user_id)) {
            return reject(new \DomainException('You must provide a user ID to delete a reaction by user.'));
        }

        if ($channel = $this->channel) {
            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->manage_messages) {
                return reject(new NoPermissionsException("You do not have permission to delete reaction by others in channel {$channel->id}."));
            }
        }

        return $this->http->delete(Endpoint::bind(Endpoint::USER_MESSAGE_REACTION, $this->channel_id, $this->id, $emoticon, $user_id));
    }

    /**
     * Deletes all reactions for a specific emoji from the message.
     *
     * @since 10.14.0
     *
     * @param Emoji|string $emoticon
     *
     * @throws \DomainException       Missing emoji when deleting reaction by reaction.
     * @throws NoPermissionsException Missing manage_messages permission when deleting others reaction.
     *
     * @return PromiseInterface
     */
    public function deleteEmojiReactions($emoticon): PromiseInterface
    {
        if ($emoticon instanceof Emoji) {
            $emoticon = $emoticon->toReactionString();
        } elseif (isset($emoticon)) {
            $emoticon = urlencode($emoticon);
        } else {
            return reject(new \DomainException('You must provide an emoji to delete reactions by emoji.'));
        }

        if ($channel = $this->channel) {
            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->manage_messages) {
                return reject(new NoPermissionsException("You do not have permission to delete reactions by others in channel {$channel->id}."));
            }
        }

        return $this->http->delete(Endpoint::bind(Endpoint::MESSAGE_REACTION_EMOJI, $this->channel_id, $this->id, $emoticon));
    }

    /**
     * Edits the message.
     *
     * @link https://docs.discord.com/developers/resources/message#edit-message
     *
     * @param MessageBuilder $message Contains the new contents of the message. Note that fields not specified in the builder will not be overwritten.
     *
     * @return PromiseInterface<Message>
     */
    public function edit(MessageBuilder $message): PromiseInterface
    {
        return $this->_edit($message)->then(function ($response) {
            $this->fill((array) $response);

            return $this;
        });
    }

    /**
     * Sends the edit request (multipart when the builder carries files) and
     * resolves with the raw API response.
     */
    private function _edit(MessageBuilder $message): PromiseInterface
    {
        if ($message->requiresMultipart()) {
            $multipart = $message->toMultipart();

            return $this->http->patch(Endpoint::bind(Endpoint::CHANNEL_MESSAGE, $this->channel_id, $this->id), (string) $multipart, $multipart->getHeaders());
        }

        return $this->http->patch(Endpoint::bind(Endpoint::CHANNEL_MESSAGE, $this->channel_id, $this->id), $message);
    }

    /**
     * Deletes the message from the channel.
     *
     * @link https://docs.discord.com/developers/resources/message#delete-message
     *
     * @param string|null $reason Reason for Audit Log (if supported).
     *
     * @return PromiseInterface
     *
     * @throws \RuntimeException      This type of message cannot be deleted.
     * @throws NoPermissionsException Missing manage_messages permission when deleting others message.
     */
    public function delete(?string $reason = null): PromiseInterface
    {
        if (! $this->isDeletable()) {
            return reject(new \RuntimeException("Cannot delete this type of message: {$this->type}", 50021));
        }

        if ($this->user_id !== $this->discord->id && $channel = $this->channel) {
            $botperms = $channel->getBotPermissions();
            if ($botperms && ! $botperms->manage_messages) {
                return reject(new NoPermissionsException("You do not have permission to delete message by others in channel {$channel->id}."));
            }
        }

        if ($channel = $this->channel) {
            return $channel->messages->delete($this, $reason);
        }

        // We can still delete the message if we don't have the channel object cached.
        $headers = [];
        if (isset($reason)) {
            $headers['X-Audit-Log-Reason'] = $reason;
        }

        return $this->http->delete(Endpoint::bind(Endpoint::CHANNEL_MESSAGE, $this->channel_id, $this->id), null, $headers);
    }

    /**
     * Creates a reaction collector for the message.
     *
     * @param callable $filter           The filter function. Returns true or false.
     * @param array    $options          Collector options.
     * @param int      $options['time']  Time in milliseconds until the collector finishes or false.
     * @param int      $options['limit'] The amount of reactions allowed or false.
     *
     * @return PromiseInterface<ExCollectionInterface<MessageReaction>>
     */
    public function createReactionCollector(callable $filter, array $options = []): PromiseInterface
    {
        $deferred = new Deferred();
        $reactions = new ($this->discord->getCollectionClass())([], null, null);
        $timer = null;

        $options = array_merge([
            'time' => false,
            'limit' => false,
        ], $options);

        $eventHandler = function (MessageReaction $reaction) use (&$eventHandler, $filter, $options, &$reactions, &$deferred, &$timer) {
            if ($reaction->message_id !== $this->id) {
                return;
            }

            $filterResult = call_user_func_array($filter, [$reaction]);

            if ($filterResult) {
                $reactions->pushItem($reaction);

                if ($options['limit'] !== false && count($reactions) >= $options['limit']) {
                    $this->discord->removeListener(Event::MESSAGE_REACTION_ADD, $eventHandler);
                    $deferred->resolve($reactions);

                    if (null !== $timer) {
                        $this->discord->getLoop()->cancelTimer($timer);
                    }
                }
            }
        };

        $this->discord->on(Event::MESSAGE_REACTION_ADD, $eventHandler);

        if ($options['time'] !== false) {
            $timer = $this->discord->getLoop()->addTimer($options['time'] / 1000, function () use (&$eventHandler, &$reactions, &$deferred) {
                $this->discord->removeListener(Event::MESSAGE_REACTION_ADD, $eventHandler);
                $deferred->resolve($reactions);
            });
        }

        return $deferred->promise();
    }

    /**
     * Adds an embed to the message.
     *
     * @param Embed $embed
     *
     * @return PromiseInterface<Message>
     */
    public function addEmbed(Embed $embed): PromiseInterface
    {
        return $this->edit(MessageBuilder::new()
            ->addEmbed($embed));
    }

    /**
     * Whether this type of message can be deleted (not due to permission).
     *
     * @return bool true if this message can be deleted.
     */
    public function isDeletable(): bool
    {
        return ! in_array($this->type, [
            self::TYPE_RECIPIENT_ADD,
            self::TYPE_RECIPIENT_REMOVE,
            self::TYPE_CALL,
            self::TYPE_CHANNEL_NAME_CHANGE,
            self::TYPE_CHANNEL_ICON_CHANGE,
            self::TYPE_GUILD_DISCOVERY_DISQUALIFIED,
            self::TYPE_GUILD_DISCOVERY_REQUALIFIED,
            self::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_INITIAL_WARNING,
            self::TYPE_GUILD_DISCOVERY_GRACE_PERIOD_FINAL_WARNING,
            self::TYPE_THREAD_STARTER_MESSAGE,
            self::TYPE_GUILD_APPLICATION_PREMIUM_SUBSCRIPTION,
            self::TYPE_GUILD_INCIDENT_ALERT_MODE_ENABLED,
            self::TYPE_GUILD_INCIDENT_ALERT_MODE_DISABLED,
            self::TYPE_GUILD_INCIDENT_REPORT_RAID,
            self::TYPE_GUILD_INCIDENT_REPORT_FALSE_ALARM,
            self::TYPE_PURCHASE_NOTIFICATION,
            self::TYPE_POLL_RESULT,
        ]);
    }

    /**
     * @inheritDoc
     *
     * @link https://docs.discord.com/developers/resources/message#edit-message-jsonform-params
     */
    #[\Override]
    public function getUpdatableAttributes(): array
    {
        return [
            'content' => $this->content,
            'flags' => $this->flags,
        ];
    }

    /**
     * Gets the originating repository of the part.
     *
     * @since 10.42.0
     *
     * @throws \Exception If the part does not have an originating repository.
     *
     * @return MessageRepository|WebhookMessageRepository The repository.
     */
    #[\Override]
    public function getRepository(): MessageRepository|WebhookMessageRepository
    {
        $channel = $this->channel ?? $this->factory->part(Channel::class, ['id' => $this->attributes['channel_id']], true);

        if (isset($this->attributes['webhook_id'])) {
            $webhook = $channel->webhooks->get('id', $this->attributes['webhook_id']);

            return $webhook->messages;
        }

        return $channel->messages;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function save(?string $reason = null): PromiseInterface
    {
        if (isset($this->attributes['channel_id'])) {
            /** @var Channel $channel */
            $channel = $this->channel ?? $this->factory->part(Channel::class, ['id' => $this->attributes['channel_id']], true);

            if ($botperms = $channel->getBotPermissions()) {
                if (! $this->created) {
                    if (! $botperms->send_messages) {
                        return reject(new NoPermissionsException("You do not have permission to send messages in channel {$channel->id}."));
                    }
                } elseif ($this->id !== $this->discord->id) {
                    if (! $botperms->manage_messages) {
                        return reject(new NoPermissionsException("You do not have permission to manage messages in channel {$channel->id}."));
                    }
                }
            }

            if (isset($this->attributes['webhook_id'])) {
                if (! $channel->webhooks->get('id', $this->attributes['webhook_id'])) {
                    return reject(new \Exception('Cannot find the webhook for this message (missing token).'));
                }
            }

            return $this->getRepository()->save($this, $reason);
        }

        return parent::save($reason);
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRepositoryAttributes(): array
    {
        return [
            'guild_id' => $this->guild_id,
            'channel_id' => $this->channel_id,
            'message_id' => $this->id,
        ];
    }
}
