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

namespace Discord\Parts\User;

use Carbon\Carbon;
use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Guild\Emoji;
use Discord\Parts\Part;
use Stringable;

/**
 * The Activity part describes activities the member is undertaking.
 *
 * If a user's Profile Privacy Setting is set to `Friends Only`, or to `Friends & Small Servers Only` in a guild with more than 200 members,
 * their custom status (an Activity object with `type` `4`) is omitted from the `activities` field of Presence Update events dispatched to that guild.
 * This applies to apps and bots subscribed to the guild's presence.
 * Other activity types (Playing, Streaming, Listening, Watching, Competing) are not affected by this setting but may be controlled by Activity Sharing settings.
 * @see https://support.discord.com/hc/en-us/articles/7931156448919-Activity-Sharing-on-Discord-FAQ

 * @link https://docs.discord.com/developers/events/gateway-events#activity-object
 *
 * @since 5.0.0 Renamed from Game to Activity
 * @since 3.2.2
 *
 * @property string                                       $name                The activity's name.
 * @property int                                          $type                Activity type.
 * @property ?string|null                                 $url                 Stream url, is validated when type is 1.
 * @property Carbon|null                                  $created_at          Timestamp of when the activity was added to the user's session.
 * @property ?Timestamps|null                             $timestamps          Unix timestamps for start and/or end of the game.
 * @property ?string|null                                 $application_id      Application id for the game.
 * @property ?int|null                                    $status_display_type Status display type; controls which field is displayed in the user's status text in the member list.
 * @property ?string|null                                 $details             What the player is currently doing.
 * @property ?string|null                                 $details_url         URL that is linked when clicking on the details text
 * @property ?string|null                                 $state               The user's current party status, or text used for a custom status.
 * @property ?string|null                                 $state_url           URL that is linked when clicking on the state text.
 * @property ?Emoji|null                                  $emoji               The emoji used for a custom status.
 * @property ?Party|null                                  $party               Information for the current party of the player.
 * @property ?Assets|null                                 $assets              Images for the presence and their hover texts.
 * @property ?Secrets|null                                $secrets             Secrets for Rich Presence joining and spectating.
 * @property ?bool|null                                   $instance            Whether or not the activity is an instanced game session.
 * @property ?int|null                                    $flags               Activity flags `OR`d together, describes what the payload includes.
 * @property ?ExCollectionInterface<Button>|Button[]|null $buttons             The custom buttons shown in the Rich Presence (max 2).
 *
 * @phpstan-property ExCollectionInterface<Button>|null $buttons
 */
class Activity extends Part implements Stringable
{
    /** Playing {name} */
    public const int TYPE_PLAYING = 0;
    /** @deprecated 10.36.31 Use `Activity::TYPE_PLAYING` */
    #[\Deprecated(message: 'Use `Activity::TYPE_PLAYING`', since: '10.36.31')]
    public const int TYPE_GAME = self::TYPE_PLAYING;
    /** Streaming {details} */
    public const int TYPE_STREAMING = 1;
    /** Listening to {name} */
    public const int TYPE_LISTENING = 2;
    /** Watching {name} */
    public const int TYPE_WATCHING = 3;
    /** {emoji} {name} */
    public const int TYPE_CUSTOM = 4;
    /** Competing in {name} */
    public const int TYPE_COMPETING = 5;

    public const int FLAG_INSTANCE = (1 << 0);
    public const int FLAG_JOIN = (1 << 1);
    public const int FLAG_SPECTATE = (1 << 2);
    public const int FLAG_JOIN_REQUEST = (1 << 3);
    public const int FLAG_SYNC = (1 << 4);
    public const int FLAG_PLAY = (1 << 5);
    public const int FLAG_PARTY_PRIVACY_FRIENDS = (1 << 6);
    public const int FLAG_PARTY_PRIVACY_VOICE_CHANNEL = (1 << 7);
    public const int FLAG_EMBEDDED = (1 << 8);

    /** Online. */
    public const string STATUS_ONLINE = 'online';
    /** Do Not Disturb. */
    public const string STATUS_DND = 'dnd';
    /** AFK. */
    public const string STATUS_IDLE = 'idle';
    /** Invisible and shown as offline. */
    public const string STATUS_INVISIBLE = 'invisible';
    /** Offline. */
    public const string STATUS_OFFLINE = 'offline';

    /** "Listening to Spotify" */
    public const int STATUS_DISPLAY_TYPE_NAME = 0;
    /** "Listening to Rick Astley" */
    public const int STATUS_DISPLAY_TYPE_STATE = 1;
    /** "Listening to Never Gonna Give You Up" */
    public const int STATUS_DISPLAY_TYPE_DETAILS = 2;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'name',
        'url',
        'type',
        'created_at',
        'timestamps',
        'application_id',
        'status_display_type',
        'details',
        'details_url',
        'state',
        'state_url',
        'emoji',
        'party',
        'assets',
        'secrets',
        'instance',
        'flags',
        'buttons',
    ];

    /**
     * Gets the created at timestamp.
     *
     * @return Carbon|null
     *
     * @throws \Exception
     */
    protected function getCreatedAtAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('created_at');
    }

    /**
     * Gets the timestamps object of the activity.
     *
     * @return Timestamps|null
     */
    protected function getTimestampsAttribute(): ?Timestamps
    {
        return $this->attributePartHelper('timestamps', Timestamps::class);
    }

    /**
     * Gets the emoji object of the activity.
     *
     * @return Emoji|null
     */
    protected function getEmojiAttribute(): ?Emoji
    {
        return $this->attributePartHelper('emoji', Emoji::class);
    }

    /**
     * Gets the party object of the activity.
     *
     * @return Party|null
     */
    protected function getPartyAttribute(): ?Party
    {
        return $this->attributePartHelper('party', Party::class);
    }

    /**
     * Gets the assets object of the activity.
     *
     * @return Assets|null
     */
    protected function getAssetsAttribute(): ?Assets
    {
        return $this->attributePartHelper('assets', Assets::class);
    }

    /**
     * Gets the secrets object of the activity.
     *
     * @return Secrets|null
     */
    protected function getSecretsAttribute(): ?Secrets
    {
        return $this->attributePartHelper('secrets', Secrets::class);
    }

    /**
     * Gets the buttons array of the activity.
     *
     * @return ExCollectionInterface<Button>|Button[]|null
     */
    protected function getButtonsAttribute(): ?ExCollectionInterface
    {
        return $this->attributeCollectionHelper('buttons', Button::class, 'label');
    }

    /**
     * Converts the activity to a string.
     *
     * @return string
     */
    #[\Override]
    public function __toString(): string
    {
        return match ($this->type) {
            self::TYPE_PLAYING => 'Playing '.$this->name,
            self::TYPE_STREAMING => 'Streaming '.$this->details,
            self::TYPE_LISTENING => 'Listening to '.$this->name,
            self::TYPE_WATCHING => 'Watching '.$this->name,
            self::TYPE_CUSTOM => "{$this->emoji} {$this->state}",
            self::TYPE_COMPETING => 'Competing in '.$this->name,
            default => $this->name,
        };
    }
}
