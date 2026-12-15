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
use Discord\Builders\CommandBuilder;
use Discord\Builders\Components\ActionRow;
use Discord\Builders\Components\Button;
use Discord\Builders\Components\Container;
use Discord\Builders\Components\Label;
use Discord\Builders\Components\Option as SelectOption;
use Discord\Builders\Components\StringSelect;
use Discord\Builders\Components\TextDisplay;
use Discord\Builders\Components\TextInput;
use Discord\Builders\MessageBuilder;
use Discord\Builders\ModalBuilder;
use Discord\Discord;
use Discord\Parts\Application\Command\Command;
use Discord\Parts\Application\Command\Option;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\Embed\Embed;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\MessageReference;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Builders serialize to the request bodies Discord documents.
 *
 * Each case compares the whole body with a recorded payload in tests/Fixtures/Payloads, so a change
 * to what DiscordPHP sends shows up as a fixture diff. Set DPHP_RECORD_PAYLOADS=1 to rewrite the
 * fixtures after an intended change, and review the diff.
 */
final class MessageBuilderTest extends DiscordTestCase
{
    public static function builders(): iterable
    {
        yield 'message-with-embed-and-components' => [static function (Discord $discord) {
            $embed = (new Embed($discord))
                ->setTitle('Testing Embed')
                ->setAuthor('DiscordPHP Bot')
                ->setDescription('Embed Description')
                ->setColor(0x00AAFF)
                ->setURL('https://discordphp.org')
                ->addField(['name' => 'Field 1', 'value' => 'Value 1', 'inline' => true])
                ->addField(['name' => 'Field 2', 'value' => 'Value 2', 'inline' => false])
                ->setFooter('Footer Value');

            return MessageBuilder::new()
                ->setContent('hello')
                ->setTts(false)
                ->addEmbed($embed)
                ->setAllowedMentions(['parse' => ['users']])
                ->addComponent(ActionRow::new()->addComponent(Button::new(Button::STYLE_PRIMARY, 'ok')->setLabel('OK')));
        }];

        yield 'message-reply' => [static fn (Discord $discord) => MessageBuilder::new()
            ->setContent('Reply to message')
            ->setMessageReference(self::original($discord), MessageReference::TYPE_DEFAULT, false)];

        yield 'message-forward' => [static fn (Discord $discord) => MessageBuilder::new()
            ->setContent('Dropped: a forward carries only its reference')
            ->setMessageReference(self::original($discord), MessageReference::TYPE_FORWARD, false)];

        yield 'message-components-v2' => [static fn () => MessageBuilder::new()
            ->setFlags(Message::FLAG_IS_COMPONENTS_V2)
            ->addComponent(Container::new()->setAccentColor(0x5865F2)->addComponent(TextDisplay::new('# DiscordPHP')))];

        yield 'slash-command' => [static fn (Discord $discord) => CommandBuilder::new()
            ->setName('roll')
            ->setDescription('Roll some dice')
            ->addOption((new Option($discord))
                ->setType(Option::INTEGER)
                ->setName('sides')
                ->setDescription('How many sides')
                ->setRequired(true)
                ->setMinValue(2)
                ->setMaxValue(100))];

        yield 'user-command' => [static fn () => CommandBuilder::new()->setType(Command::USER)->setName('Inspect')];

        yield 'modal' => [static fn () => ModalBuilder::new('Feedback', 'feedback', [
            Label::new('Your name', TextInput::new(null, TextInput::STYLE_SHORT, 'name')->setRequired(true)),
            Label::new('Rating', StringSelect::new('rating')->addOption(SelectOption::new('Good', 'good'))->addOption(SelectOption::new('Bad', 'bad'))),
        ])];

        yield 'channel' => [static fn () => ChannelBuilder::new('general')
            ->setType(Channel::TYPE_GUILD_TEXT)
            ->setTopic('Talk here')
            ->setRateLimitPerUser(5)
            ->setNsfw(false)];
    }

    #[DataProvider('builders')]
    public function testBuilderSerializesToTheRecordedPayload(callable $build): void
    {
        $name = $this->dataName();
        $path = __DIR__.'/../Fixtures/Payloads/'.$name.'.json';
        $actual = json_decode(json_encode($build(getMockDiscord()), JSON_THROW_ON_ERROR), true);

        if (getenv('DPHP_RECORD_PAYLOADS')) {
            file_put_contents($path, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);
        }

        $this->assertFileExists($path, 'Record the payload with DPHP_RECORD_PAYLOADS=1 and review it.');
        $this->assertSame(json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR), $actual);
    }

    public function testAnEmptyMessageIsRefused(): void
    {
        $this->expectException(\Discord\Http\Exceptions\RequestFailedException::class);

        json_encode(MessageBuilder::new(), JSON_THROW_ON_ERROR);
    }

    public function testAnEditThatSetsNoComponentsLeavesThemAlone(): void
    {
        // Sending "components": [] on an edit removes the message's buttons and menus.
        $this->assertArrayNotHasKey('components', MessageBuilder::new()->setContent('edited')->jsonSerialize());
    }

    public function testClearingComponentsSendsAnEmptyList(): void
    {
        $builder = MessageBuilder::new()
            ->addComponent(ActionRow::new()->addComponent(Button::new(Button::STYLE_PRIMARY, 'ok')->setLabel('OK')))
            ->setComponents([]);

        $this->assertSame(['components' => []], $builder->jsonSerialize());
    }

    public function testRemovingTheLastComponentStillSendsTheEmptyList(): void
    {
        $row = ActionRow::new()->addComponent(Button::new(Button::STYLE_PRIMARY, 'ok')->setLabel('OK'));
        $builder = MessageBuilder::new()->setContent('x')->addComponent($row)->removeComponent($row);

        $this->assertSame(['content' => 'x', 'components' => []], $builder->jsonSerialize());
    }

    private static function original(Discord $discord): Message
    {
        return $discord->getFactory()->part(Message::class, ['id' => '1', 'channel_id' => '2', 'guild_id' => '3'], true);
    }
}
