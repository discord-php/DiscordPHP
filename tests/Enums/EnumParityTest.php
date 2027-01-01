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

use Discord\Builders\ChannelBuilder;
use Discord\Builders\Components\ComponentObject;
use Discord\Enums\ApplicationCommandOptionType;
use Discord\Enums\ApplicationCommandType;
use Discord\Enums\ChannelType;
use Discord\Enums\ComponentType;
use Discord\Enums\ForumLayoutType;
use Discord\Enums\InteractionResponseType;
use Discord\Enums\InteractionType;
use Discord\Enums\MessageType;
use Discord\Enums\SortOrderType;
use Discord\Enums\StickerFormatType;
use Discord\Enums\StickerType;
use Discord\Enums\VideoQualityMode;
use Discord\Enums\WebhookType;
use Discord\Parts\Application\Command\Command;
use Discord\Parts\Application\Command\Option;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\Component;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Thread\PublicThread;
use Discord\Parts\Channel\Thread\Thread;
use Discord\Parts\Guild\Sticker;
use Discord\Parts\Interactions\Interaction;
use Discord\Parts\Interactions\ModalSubmit;
use Discord\Parts\Webhook\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnumParityTest extends TestCase
{
    public static function families(): array
    {
        return [
            'channel' => [ChannelType::class, Channel::class, 'TYPE_'],
            'video quality' => [VideoQualityMode::class, Channel::class, 'VIDEO_QUALITY_'],
            'sort order' => [SortOrderType::class, Channel::class, 'SORT_ORDER_'],
            'forum layout' => [ForumLayoutType::class, Channel::class, 'FORUM_LAYOUT_'],
            'interaction' => [InteractionType::class, Interaction::class, 'TYPE_'],
            'interaction response' => [InteractionResponseType::class, Interaction::class, 'RESPONSE_TYPE_'],
            'component' => [ComponentType::class, ComponentObject::class, 'TYPE_'],
            'command' => [ApplicationCommandType::class, Command::class, ''],
            'option' => [ApplicationCommandOptionType::class, Option::class, ''],
            'message' => [MessageType::class, Message::class, 'TYPE_'],
            'webhook' => [WebhookType::class, Webhook::class, 'TYPE_'],
            'sticker' => [StickerType::class, Sticker::class, 'TYPE_'],
            'sticker format' => [StickerFormatType::class, Sticker::class, 'FORMAT_TYPE_'],
        ];
    }

    /**
     * Every case has an identically valued class constant, so int-based user code keeps working.
     */
    #[DataProvider('families')]
    public function testEveryCaseHasAMatchingConstant(string $enum, string $class, string $prefix): void
    {
        $constants = [];
        foreach ((new ReflectionClass($class))->getConstants() as $name => $value) {
            if ($prefix === '' || str_starts_with($name, $prefix)) {
                $constants[strtolower(str_replace('_', '', substr($name, strlen($prefix))))] ??= [$name, $value];
            }
        }

        foreach ($enum::cases() as $case) {
            $key = strtolower($case->name);
            $this->assertArrayHasKey($key, $constants, "{$class} has no constant for {$enum}::{$case->name}");
            $this->assertSame($case->value, $constants[$key][1], $constants[$key][0]);
        }
    }

    public function testChannelTypesMapIsCoveredByTheEnum(): void
    {
        $this->assertSame(array_map(fn ($c) => $c->value, ChannelType::cases()), array_keys(Channel::TYPES));
        $this->assertSame(Channel::TYPES, ChannelBuilder::TYPES);

        foreach (ChannelType::cases() as $case) {
            $this->assertSame(Channel::TYPES[$case->value], $case->partClass());
        }
    }

    public function testTypesMapKeysAreKnownCases(): void
    {
        foreach ([[Interaction::TYPES, InteractionType::class], [Component::TYPES, ComponentType::class], [ComponentObject::TYPES, ComponentType::class]] as [$map, $enum]) {
            foreach (array_keys($map) as $key) {
                if ($key !== 0) {
                    $this->assertNotNull($enum::tryFrom($key), "{$enum} lacks {$key}");
                }
            }
        }
    }

    public function testDispatch(): void
    {
        $this->assertSame(PublicThread::class, ChannelType::classFor(11));
        $this->assertSame(PublicThread::class, ChannelType::classFor(ChannelType::PublicThread));
        $this->assertSame(Channel::class, ChannelType::classFor(999));
        $this->assertSame(Thread::class, ChannelType::classFor(null, Thread::class));
        $this->assertTrue(ChannelType::PrivateThread->isThread());
        $this->assertFalse(ChannelType::GuildText->isThread());
        $this->assertTrue(ChannelType::GroupDm->isPrivate());
        $this->assertTrue(ChannelType::GuildStageVoice->isVoice());

        $this->assertSame(ModalSubmit::class, InteractionType::classFor(5));
        $this->assertSame(Interaction::class, InteractionType::classFor(999));

        $this->assertSame(Component::TYPES[2], ComponentType::classFor(2));
        $this->assertSame(Component::class, ComponentType::classFor(ComponentType::ContentInventoryEntry));
        $this->assertSame(Component::class, ComponentType::classFor(999));
        $this->assertSame(ComponentObject::TYPES[2], ComponentType::Button->builderClass());
        $this->assertNull(ComponentType::CheckpointCard->builderClass());
    }

    public function testBuildersAcceptEnums(): void
    {
        $builder = ChannelBuilder::new('general')->setType(ChannelType::GuildVoice);
        $this->assertSame(ChannelType::GuildVoice->value, $builder->jsonSerialize()['type']);
    }
}
