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

use Carbon\Carbon;
use Discord\Helpers\Collection;
use Discord\Helpers\CollectionInterface;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\ActionRow;
use Discord\Parts\Channel\Message\Attachment;
use Discord\Parts\Channel\Message\Embed\EmbedPollResult;
use Discord\Parts\Channel\Message\Embed\EmbedRich;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\MessageReference;
use Discord\Parts\Channel\Message\Reaction;
use Discord\Parts\Channel\Thread\Thread;
use Discord\Parts\Channel\Thread\ThreadMetadata;
use Discord\Parts\Guild\Emoji;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\Guild\Role\Colors;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Guild\Role\RoleTags;
use Discord\Parts\Interactions\Interaction;
use Discord\Parts\Interactions\Request\InteractionData;
use Discord\Parts\Part;
use Discord\Parts\Permissions\ChannelPermission;
use Discord\Parts\Permissions\RolePermission;
use Discord\Parts\User\AvatarDecorationData;
use Discord\Parts\User\PrimaryGuild;
use Discord\Parts\User\User;
use Discord\Repository\Channel\ReactionRepository;
use Discord\Repository\Guild\RoleRepository;
use Discord\Voice\Any as VoiceAny;
use Discord\Voice\Hello as VoiceHello;
use Discord\Voice\Ready as VoiceReady;
use Discord\Voice\SessionDescription as VoiceSessionDescription;
use Discord\Voice\Speaking as VoiceSpeaking;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The shape of Discord's payloads, checked offline.
 *
 * Each fixture in tests/Fixtures/Parts is an object as Discord sends it (based on the examples in
 * Discord's documentation). The tests check that a Part keeps every field, gives each one the type
 * DiscordPHP documents, survives a partial payload without errors, and serializes the fields back.
 * When Discord adds or reshapes a field, update the fixture and the expected types here.
 */
final class PartShapeTest extends DiscordTestCase
{
    /**
     * Fixture name, Part class, and the type each field reads as: a scalar type name as
     * get_debug_type() spells it, a class, or a class followed by <Item> for a collection.
     */
    public static function shapes(): iterable
    {
        yield 'user' => ['user', User::class, [
            'id' => 'string', 'username' => 'string', 'discriminator' => 'string', 'global_name' => 'string',
            'avatar' => 'string', 'bot' => 'bool', 'system' => 'bool', 'mfa_enabled' => 'bool', 'banner' => 'string',
            'accent_color' => 'int', 'locale' => 'string', 'verified' => 'bool', 'flags' => 'int', 'premium_type' => 'int',
            'public_flags' => 'int', 'avatar_decoration_data' => AvatarDecorationData::class, 'primary_guild' => PrimaryGuild::class,
        ]];

        yield 'role' => ['role', Role::class, [
            'id' => 'string', 'name' => 'string', 'color' => 'int', 'colors' => Colors::class, 'hoist' => 'bool',
            'icon' => 'string', 'unicode_emoji' => 'null', 'position' => 'int', 'permissions' => RolePermission::class,
            'managed' => 'bool', 'mentionable' => 'bool', 'tags' => RoleTags::class, 'flags' => 'int',
        ]];

        yield 'emoji' => ['emoji', Emoji::class, [
            'id' => 'string', 'name' => 'string', 'roles' => Collection::class, 'user' => User::class,
            'require_colons' => 'bool', 'managed' => 'bool', 'animated' => 'bool', 'available' => 'bool',
        ]];

        yield 'member' => ['member', Member::class, [
            'user' => User::class, 'nick' => 'string', 'avatar' => 'null', 'banner' => 'null', 'roles' => Collection::class,
            'joined_at' => Carbon::class, 'premium_since' => 'null', 'deaf' => 'bool', 'mute' => 'bool', 'flags' => 'int',
            'pending' => 'bool', 'communication_disabled_until' => 'null', 'guild_id' => 'string',
        ]];

        yield 'channel' => ['channel', Channel::class, [
            'id' => 'string', 'guild_id' => 'string', 'name' => 'string', 'type' => 'int', 'position' => 'int',
            'permission_overwrites' => 'array', 'rate_limit_per_user' => 'int', 'nsfw' => 'bool', 'topic' => 'string',
            'last_message_id' => 'string', 'parent_id' => 'string', 'default_auto_archive_duration' => 'int', 'flags' => 'int',
        ]];

        yield 'thread' => ['thread', Thread::class, [
            'id' => 'string', 'guild_id' => 'string', 'parent_id' => 'string', 'owner_id' => 'string', 'name' => 'string',
            'type' => 'int', 'last_message_id' => 'string', 'message_count' => 'int', 'member_count' => 'int',
            'rate_limit_per_user' => 'int', 'thread_metadata' => ThreadMetadata::class, 'total_message_sent' => 'int',
            'applied_tags' => 'array', 'flags' => 'int',
        ]];

        yield 'message' => ['message', Message::class, [
            'id' => 'string', 'channel_id' => 'string', 'author' => User::class, 'content' => 'string',
            'timestamp' => Carbon::class, 'edited_timestamp' => 'null', 'tts' => 'bool', 'mention_everyone' => 'bool',
            'mentions' => Collection::class, 'mention_roles' => Collection::class,
            'attachments' => Collection::class.'<'.Attachment::class.'>', 'embeds' => Collection::class.'<'.EmbedRich::class.'>',
            'reactions' => ReactionRepository::class.'<'.Reaction::class.'>', 'nonce' => 'string', 'pinned' => 'bool',
            'type' => 'int', 'flags' => 'int', 'message_reference' => MessageReference::class,
            'components' => Collection::class.'<'.ActionRow::class.'>',
        ]];

        // A poll result message (type 46) points back at the poll; guild_id is present when the poll is in a guild.
        yield 'poll result message' => ['poll_result_message', Message::class, [
            'id' => 'string', 'channel_id' => 'string', 'guild_id' => 'string', 'author' => User::class, 'content' => 'string',
            'timestamp' => Carbon::class, 'edited_timestamp' => 'null', 'tts' => 'bool', 'mention_everyone' => 'bool',
            'mentions' => Collection::class.'<'.User::class.'>', 'mention_roles' => Collection::class, 'attachments' => Collection::class,
            'embeds' => Collection::class.'<'.EmbedPollResult::class.'>', 'pinned' => 'bool', 'type' => 'int', 'flags' => 'int',
            'message_reference' => MessageReference::class,
        ]];

        yield 'guild' => ['guild', Guild::class, [
            'id' => 'string', 'name' => 'string', 'icon' => 'string', 'splash' => 'null', 'discovery_splash' => 'null',
            'owner_id' => 'string', 'afk_channel_id' => 'null', 'afk_timeout' => 'int', 'widget_enabled' => 'bool',
            'widget_channel_id' => 'null', 'verification_level' => 'int', 'default_message_notifications' => 'int',
            'explicit_content_filter' => 'int', 'roles' => RoleRepository::class.'<'.Role::class.'>', 'features' => 'array',
            'mfa_level' => 'int', 'application_id' => 'null', 'system_channel_id' => 'null', 'system_channel_flags' => 'int',
            'rules_channel_id' => 'string', 'max_presences' => 'int', 'max_members' => 'int', 'vanity_url_code' => 'string',
            'description' => 'string', 'banner' => 'string', 'premium_tier' => 'int', 'premium_subscription_count' => 'int',
            'preferred_locale' => 'string', 'public_updates_channel_id' => 'string', 'max_video_channel_users' => 'int',
            'approximate_member_count' => 'int', 'approximate_presence_count' => 'int', 'nsfw_level' => 'int',
            'premium_progress_bar_enabled' => 'bool', 'safety_alerts_channel_id' => 'null',
        ]];

        // Voice gateway payloads, from the examples in Discord's voice connections documentation. The Ready
        // example there has no streams; the gateway sends them, so the fixture has one to tell its SSRC apart.
        yield 'voice hello' => ['voice_hello', VoiceHello::class, ['heartbeat_interval' => 'int', 'v' => 'int']];

        yield 'voice ready' => ['voice_ready', VoiceReady::class, [
            'streams' => 'array', 'ssrc' => 'int', 'ip' => 'string', 'port' => 'int', 'modes' => 'array', 'experiments' => 'array',
        ]];

        yield 'voice session description' => ['voice_session_description', VoiceSessionDescription::class, [
            'mode' => 'string', 'secret_key' => 'string', 'dave_protocol_version' => 'int',
        ]];

        yield 'voice speaking' => ['voice_speaking', VoiceSpeaking::class, ['user_id' => 'string', 'ssrc' => 'int', 'speaking' => 'bool']];

        yield 'voice media sink wants' => ['voice_media_sink_wants', VoiceAny::class, ['any' => 'int']];

        yield 'interaction' => ['interaction', Interaction::class, [
            'id' => 'string', 'application_id' => 'string', 'type' => 'int', 'data' => InteractionData::class,
            'guild_id' => 'string', 'channel_id' => 'string', 'member' => Member::class, 'token' => 'string',
            'version' => 'int', 'app_permissions' => ChannelPermission::class, 'locale' => 'string',
            'guild_locale' => 'string', 'entitlements' => 'array', 'context' => 'int', 'attachment_size_limit' => 'int',
        ]];
    }

    #[DataProvider('shapes')]
    public function testEveryFieldInThePayloadIsKept(string $fixture, string $class, array $types): void
    {
        $data = self::fixture($fixture);
        $this->assertSame([], array_values(array_diff(array_keys($types), array_keys($data))), 'Every expected type names a field of the fixture.');
        $part = self::part($class, $data);

        $fillable = (fn () => $this->fillable)->call($part);
        $this->assertSame([], array_values(array_diff(array_keys($data), $fillable)), "$class drops these fields of Discord's payload.");
        $this->assertSame([], array_values(array_diff(array_keys($data), array_keys($part->jsonSerialize()))), "$class does not serialize these fields back.");
    }

    #[DataProvider('shapes')]
    public function testEachFieldReadsAsItsDocumentedType(string $fixture, string $class, array $types): void
    {
        $part = self::part($class, self::fixture($fixture));

        foreach ($types as $key => $expected) {
            $this->assertSame($expected, self::typeOf($part->{$key}), "$class::\$$key");
        }
    }

    #[DataProvider('shapes')]
    public function testAPartialPayloadReadsWithoutErrors(string $fixture, string $class, array $types): void
    {
        // Discord sends partial objects in many places: mentions, audit logs, interaction resolved data.
        // A field it leaves out must read as null or empty, never as an error or a warning.
        $part = self::part($class, ['id' => '1']);

        foreach (array_keys($types) as $key) {
            if ($key === 'id') {
                continue;
            }

            $value = $part->{$key};
            $empty = $value === null
                || $value === []
                || ($value instanceof CollectionInterface && count($value) === 0)
                || ($value instanceof RolePermission && $value->bitwise === 0)
                || ($key === 'avatar' && $part instanceof User); // A user without an avatar has the default one.
            $this->assertTrue($empty, "$class::\$$key should be empty on a partial payload, got ".self::typeOf($value));
        }
    }

    public function testNestedValuesSurviveHydration(): void
    {
        $message = self::part(Message::class, self::fixture('message'));
        $this->assertSame('2017-07-11T17:27:07+00:00', $message->timestamp->toIso8601String());
        $this->assertSame('306588351130107906', $message->message_reference->message_id);
        $this->assertSame('Field 1', $message->embeds->first()->fields->first()->name);
        $this->assertTrue($message->embeds->first()->fields->first()->inline);
        $this->assertSame('ok', $message->components->first()->components->first()->custom_id);
        $this->assertSame(1, $message->reactions->first()->count);

        $pollResult = self::part(Message::class, self::fixture('poll_result_message'));
        $this->assertSame(Message::TYPE_POLL_RESULT, $pollResult->type);
        $this->assertSame('1299999999999999999', $pollResult->message_reference->message_id);
        $this->assertSame('290926798999357250', $pollResult->message_reference->channel_id);
        $this->assertSame('290926798626357250', $pollResult->message_reference->guild_id);

        $role = self::part(Role::class, self::fixture('role'));
        $this->assertSame(66321471, (int) $role->permissions->bitwise);
        $this->assertSame('1234', $role->tags->bot_id);

        $interaction = self::part(Interaction::class, self::fixture('interaction'));
        $this->assertSame('roll', $interaction->data->name);
        $this->assertSame(6, $interaction->data->options->first()->value);
        $this->assertSame('53908232506183680', $interaction->member->user->id);

        // $ssrc keeps reading the first stream's SSRC; the connection's own audio SSRC is $audio_ssrc.
        $ready = self::part(VoiceReady::class, self::fixture('voice_ready'));
        $this->assertSame(2, $ready->ssrc);
        $this->assertSame(2, $ready->stream_ssrc);
        $this->assertSame(1, $ready->audio_ssrc);
        $streamless = self::part(VoiceReady::class, ['ssrc' => 1, 'ip' => '127.0.0.1', 'port' => 1234]);
        $this->assertSame(1, $streamless->ssrc);
        $this->assertNull($streamless->stream_ssrc);
        $this->assertSame(3, $ready->rtx_ssrc);

        $sessionDescription = self::part(VoiceSessionDescription::class, self::fixture('voice_session_description'));
        $this->assertSame(pack('C*', ...range(1, 32)), $sessionDescription->secret_key);
        $this->assertSame('*****', $sessionDescription->__debugInfo()['secret_key']);

        $thread = self::part(Thread::class, self::fixture('thread'));
        $this->assertSame(1440, $thread->thread_metadata->auto_archive_duration);
        $this->assertFalse($thread->thread_metadata->archived);
    }

    private static function fixture(string $name): array
    {
        return (array) json_decode(file_get_contents(__DIR__.'/../Fixtures/Parts/'.$name.'.json'), false, 512, JSON_THROW_ON_ERROR);
    }

    private static function part(string $class, array $data): Part
    {
        return getMockDiscord()->getFactory()->part($class, $data, true);
    }

    private static function typeOf(mixed $value): string
    {
        if (! is_object($value)) {
            return get_debug_type($value);
        }

        if ($value instanceof CollectionInterface && ($first = $value->first()) !== null) {
            return get_class($value).'<'.get_class($first).'>';
        }

        return get_class($value);
    }
}
