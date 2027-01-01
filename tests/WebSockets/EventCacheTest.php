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

use Discord\Discord;
use Discord\Parts\Application\Application;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\Client;
use Discord\WebSockets\Event;
use Discord\WebSockets\Events\ChannelCreate;
use Discord\WebSockets\Events\EntitlementCreate;
use Discord\WebSockets\Events\EntitlementUpdate;
use Discord\WebSockets\Events\GuildCreate;
use Discord\WebSockets\Events\InteractionCreate;
use Discord\WebSockets\Events\InviteCreate;
use Discord\WebSockets\Events\InviteDelete;
use Discord\WebSockets\Events\MessageCreate;
use Discord\WebSockets\Events\MessagePollVoteAdd;
use Discord\WebSockets\Events\MessagePollVoteRemove;
use Discord\WebSockets\Events\MessageReactionAdd;
use Discord\WebSockets\Events\MessageUpdate;
use Discord\WebSockets\Events\ThreadListSync;
use Discord\WebSockets\Intents;

use function Discord\promiseFromGenerator;

/**
 * What the event handlers leave in the cache, and pass to listeners.
 */
final class EventCacheTest extends DiscordTestCase
{
    private const array FIVE = ['id' => '5', 'username' => 'five'];

    private Discord $discord;

    protected function setUp(): void
    {
        $this->discord = getMockDiscord(['storeMessages' => true, 'intents' => Intents::getDefaultIntents() | Intents::MESSAGE_CONTENT]);
        (function () {
            $this->client = $this->factory->part(Client::class, ['id' => '1', 'username' => 'bot'], true);
        })->call($this->discord);
    }

    public function testAnInteractionCachesMembersWithTheirRolesAndNickname(): void
    {
        $guild = $this->guild();

        $interaction = $this->handle(InteractionCreate::class, $this->interaction('10'));

        foreach (['5' => 'Fiver', '6' => 'Sixer', '7' => 'Seven'] as $id => $nick) {
            $member = $guild->members->get('id', $id);
            $this->assertSame($nick, $member->nick);
            $this->assertSame(['10'], $member->getRawAttributes()['roles']);
            $this->assertSame((string) $id, $member->user->id);
        }
        $this->assertArrayNotHasKey('permissions', $guild->members->get('id', '6')->getRawAttributes(), 'those are for one channel only');
        $this->assertSame(['Fiver', 'Sixer', 'Seven'], $this->nicknames($interaction));
    }

    public function testAnInteractionInAnUnknownGuildResolvesEachMember(): void
    {
        $this->assertSame(['Fiver', 'Sixer', 'Seven'], $this->nicknames($this->handle(InteractionCreate::class, $this->interaction('11'))));
    }

    public function testAnInteractionOfAnUncachedMemberHasTheirPermissions(): void
    {
        $this->guild(['members' => []]);

        $interaction = $this->handle(InteractionCreate::class, $this->interaction('10'));

        $this->assertTrue($interaction->member->permissions->administrator);
        $this->assertFalse($interaction->member->permissions->ban_members);
    }

    public function testEachInteractionHasThePermissionsOfItsOwnChannel(): void
    {
        $this->guild(['members' => []]);

        $first = $this->handle(InteractionCreate::class, $this->interaction('10'));
        $data = $this->interaction('10');
        $data['member']['permissions'] = '4';
        $second = $this->handle(InteractionCreate::class, $data);

        $this->assertTrue($first->member->permissions->administrator);
        $this->assertFalse($first->member->permissions->ban_members);
        $this->assertFalse($second->member->permissions->administrator);
        $this->assertTrue($second->member->permissions->ban_members);
    }

    public function testAnInteractionMemberKeepsTheirPermissionsWhenSerialized(): void
    {
        $this->guild(['members' => []]);
        $member = $this->handle(InteractionCreate::class, $this->interaction('10'))->member;

        $restored = $this->discord->getFactory()->part(Member::class, unserialize(serialize($member->getRawAttributes())), true);

        $this->assertTrue($restored->permissions->administrator);
        $this->assertFalse($restored->permissions->ban_members);
    }

    public function testAPollKeepsItsAnswersWhenPeopleVote(): void
    {
        $this->guild();
        $message = $this->message(['poll' => [
            'question' => ['text' => 'Well?'],
            'answers' => [['answer_id' => 1, 'poll_media' => ['text' => 'Yes']], ['answer_id' => 2, 'poll_media' => ['text' => 'No']]],
            'allow_multiselect' => false,
            'layout_type' => 1,
        ]]);
        $vote = ['user_id' => '5', 'channel_id' => '20', 'message_id' => '100', 'guild_id' => '10', 'answer_id' => 1];

        foreach ([null, MessagePollVoteAdd::class, MessagePollVoteRemove::class] as $event) {
            if ($event !== null) {
                $this->assertSame('5', $this->handle($event, $vote)->user_id);
            }
            $this->assertSame('Yes', $message->poll->answers->get('answer_id', 1)?->poll_media->text);
            $this->assertCount(2, $message->poll->answers);
        }
    }

    public function testAReactionByAnotherUserKeepsTheBotsOwn(): void
    {
        $this->guild();
        $message = $this->message();
        $reaction = ['channel_id' => '20', 'message_id' => '100', 'guild_id' => '10', 'emoji' => ['id' => null, 'name' => '🦆']];

        $this->handle(MessageReactionAdd::class, ['user_id' => '1'] + $reaction);
        $this->handle(MessageReactionAdd::class, ['user_id' => '5'] + $reaction);

        $this->assertSame(2, $message->reactions->first()->count);
        $this->assertTrue($message->reactions->first()->me);
    }

    public function testAnEditedDirectMessageHasItsOldVersion(): void
    {
        $this->handle(ChannelCreate::class, ['id' => '40', 'type' => 1, 'recipients' => [self::FIVE]]);
        $message = ['channel_id' => '40', 'guild_id' => null];
        $this->handle(MessageCreate::class, $this->messageData($message));

        [$new, $old] = $this->handle(MessageUpdate::class, $this->messageData($message + ['content' => 'new']));

        $this->assertSame('new', $new->content);
        $this->assertSame('old', $old?->content);
        $this->assertSame('new', $this->discord->private_channels->get('id', '40')->messages->get('id', '100')->content);
    }

    public function testADeletedInviteLeavesTheGuildToo(): void
    {
        $guild = $this->guild();
        $invite = ['code' => 'abc', 'channel_id' => '20', 'guild_id' => '10'];
        $this->handle(InviteCreate::class, $invite);
        $this->assertNotNull($guild->invites->get('code', 'abc'));

        $this->handle(InviteDelete::class, $invite);

        $this->assertNull($guild->invites->get('code', 'abc'));
        $this->assertNull($guild->channels->get('id', '20')->invites->get('code', 'abc'));
    }

    public function testAThreadSyncOfTheWholeGuildCachesItsThreads(): void
    {
        $guild = $this->guild();

        $this->handle(ThreadListSync::class, [
            'guild_id' => '10',
            'threads' => [['id' => '31', 'type' => 11, 'parent_id' => '20', 'guild_id' => '10', 'name' => 'thread']],
            'members' => [],
        ]);

        $this->assertSame('thread', $guild->channels->get('id', '20')->threads->get('id', '31')?->name);
    }

    public function testAnUpdatedEntitlementHasItsOldVersion(): void
    {
        $this->discord->application = $this->discord->getFactory()->part(Application::class, ['id' => '7'], true);
        $this->handle(EntitlementCreate::class, ['id' => '90', 'sku_id' => '91', 'deleted' => false]);

        [$new, $old] = $this->handle(EntitlementUpdate::class, ['id' => '90', 'sku_id' => '91', 'deleted' => true]);

        $this->assertTrue($new->deleted);
        $this->assertFalse($old?->deleted);
    }

    public function testAGuildWithoutMembersIsCached(): void
    {
        $this->assertSame('guild', $this->guild(['members' => [], 'presences' => [['user' => ['id' => '5']]]])?->name);
    }

    public function testChannelInfoReachesItsListeners(): void
    {
        $received = null;
        $this->discord->on(Event::CHANNEL_INFO, function ($info) use (&$received): void {
            $received = $info;
        });

        $info = ['guild_id' => '10', 'channels' => []];
        (fn () => $this->emitDispatchResult((object) ['t' => Event::CHANNEL_INFO], ['alternatives' => []], $info))->call($this->discord);

        $this->assertSame($info, $received);
    }

    /** @return mixed What the handler passes on. */
    private function handle(string $event, array $data)
    {
        $result = (new $event($this->discord))->handle(json_decode(json_encode($data)));

        if ($result instanceof Generator) {
            promiseFromGenerator($result)->then(
                function ($value) use (&$result): void {
                    $result = $value;
                },
                function (Throwable $e) use (&$result): void {
                    $result = $e;
                }
            );
        }

        if ($result instanceof Throwable) {
            throw $result;
        }

        return $result;
    }

    private function guild(array $data = []): ?Guild
    {
        $this->handle(GuildCreate::class, $data + [
            'id' => '10',
            'name' => 'guild',
            'large' => false,
            'member_count' => 1,
            'roles' => [['id' => '10', 'name' => '@everyone', 'permissions' => '0', 'position' => 0]],
            'channels' => [['id' => '20', 'type' => 0, 'name' => 'channel', 'position' => 0]],
            'members' => [['user' => self::FIVE, 'roles' => ['10'], 'nick' => 'Old nickname']],
            'emojis' => [], 'presences' => [], 'voice_states' => [], 'threads' => [],
            'stage_instances' => [], 'guild_scheduled_events' => [], 'soundboard_sounds' => [],
        ]);

        return $this->discord->guilds->get('id', '10');
    }

    private function messageData(array $data): array
    {
        return array_filter($data + [
            'id' => '100',
            'channel_id' => '20',
            'guild_id' => '10',
            'type' => 0,
            'content' => 'old',
            'author' => self::FIVE,
            'timestamp' => '2020-01-01T00:00:00+00:00',
        ], fn ($value) => $value !== null);
    }

    private function message(array $data = []): Message
    {
        $this->handle(MessageCreate::class, $this->messageData($data));

        return $this->discord->guilds->get('id', '10')->channels->get('id', '20')->messages->get('id', '100');
    }

    private function interaction(string $guild_id): array
    {
        $member = fn (string $nick) => ['roles' => ['10'], 'nick' => $nick, 'permissions' => '8'];

        return [
            'id' => '900', 'application_id' => '7', 'type' => 2, 'token' => 'token', 'version' => 1,
            'guild_id' => $guild_id, 'channel_id' => '20',
            'member' => ['user' => self::FIVE] + $member('Fiver'),
            'data' => ['id' => '901', 'name' => 'command', 'type' => 1, 'resolved' => [
                'users' => ['5' => self::FIVE, '6' => ['id' => '6', 'username' => 'six'], '7' => ['id' => '7', 'username' => 'seven']],
                'members' => ['5' => $member('Fiver'), '6' => $member('Sixer'), '7' => $member('Seven')],
            ]],
        ];
    }

    /** @return list<?string> */
    private function nicknames(object $interaction): array
    {
        $nicknames = [];
        foreach ($interaction->data->resolved->members as $member) {
            $nicknames[] = $member->nick;
        }

        return $nicknames;
    }
}
