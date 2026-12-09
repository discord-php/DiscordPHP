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

use Discord\Builders\Components\Button;
use Discord\Builders\Components\Collapsible;
use Discord\Builders\Components\CollapsibleItem;
use Discord\Builders\Components\ComponentObject;
use Discord\Builders\Components\Container;
use Discord\Builders\Components\MenuActionItem;
use Discord\Builders\Components\OverflowMenu;
use Discord\Builders\Components\OverflowMenuGroup;
use Discord\Builders\Components\SectionV2;
use Discord\Builders\Components\TextDisplay;
use Discord\Builders\Components\Thumbnail;
use Discord\Builders\MessageBuilder;
use Discord\Parts\Channel\Message\Button as ButtonPart;
use Discord\Parts\Channel\Message\Component as ComponentPart;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\OverflowMenu as OverflowMenuPart;
use Discord\Parts\Channel\Message\SectionV2 as SectionV2Part;
use Discord\Parts\Channel\Message\Thumbnail as ThumbnailPart;

final class SectionV2Test extends DiscordTestCase
{
    public function testTypeIsRegistered(): void
    {
        $this->assertSame(29, ComponentObject::TYPE_SECTION_V2);
        $this->assertSame(SectionV2::class, ComponentObject::TYPES[29]);
        $this->assertSame(SectionV2Part::class, ComponentPart::TYPES[29]);
        $this->assertSame(['Message'], SectionV2::USAGE);
    }

    public function testSerializesBothAccessories(): void
    {
        $section = SectionV2::new()
            ->addComponent('## Bulbasaur')
            ->setLeadingAccessory(Thumbnail::new('https://example.com/1.png'))
            ->setTrailingAccessory(Button::new(Button::STYLE_SECONDARY, 'dex_1')->setLabel('Details'));

        $json = json_decode(json_encode($section), true);

        $this->assertSame(29, $json['type']);
        $this->assertSame([['type' => 10, 'content' => '## Bulbasaur']], $json['components']);
        $this->assertSame(11, $json['leading_accessory']['type']);
        $this->assertSame('https://example.com/1.png', $json['leading_accessory']['media']['url']);
        $this->assertSame(2, $json['trailing_accessory']['type']);
        $this->assertSame('dex_1', $json['trailing_accessory']['custom_id']);
        $this->assertArrayNotHasKey('accessory', $json);
    }

    public function testAccessoriesAreOptional(): void
    {
        $json = json_decode(json_encode(SectionV2::new()->addComponent('Just text')), true);

        $this->assertSame(['type' => 29, 'components' => [['type' => 10, 'content' => 'Just text']]], $json);
    }

    public function testAccessoriesCanBeCleared(): void
    {
        $section = SectionV2::new()
            ->addComponent('Text')
            ->setLeadingAccessory(Thumbnail::new('https://example.com/1.png'))
            ->setLeadingAccessory(null)
            ->setTrailingAccessory(Thumbnail::new('https://example.com/2.png'));

        $this->assertNull($section->getLeadingAccessory());
        $this->assertCount(1, $section->getAccessories());
        $this->assertArrayNotHasKey('leading_accessory', json_decode(json_encode($section), true));
    }

    public function testRequiresTextComponent(): void
    {
        $this->expectException(\DomainException::class);
        json_encode(SectionV2::new()->setTrailingAccessory(Thumbnail::new('https://example.com/1.png')), JSON_THROW_ON_ERROR);
    }

    public function testRejectsMoreThanThreeTextComponents(): void
    {
        $section = SectionV2::new()->addComponent('a')->addComponent('b')->addComponent(TextDisplay::new('c'));

        $this->expectException(\OverflowException::class);
        $section->addComponent('d');
    }

    public function testRejectsNonTextChildren(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SectionV2::new()->addComponent(Thumbnail::new('https://example.com/1.png'));
    }

    public function testLeadingAccessoryOnlyAcceptsThumbnail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SectionV2::new()->setLeadingAccessory(Button::new(Button::STYLE_PRIMARY, 'x'));
    }

    public function testTrailingAccessoryRejectsOtherComponents(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SectionV2::new()->setTrailingAccessory(TextDisplay::new('nope'));
    }

    public function testTrailingAccessoryAcceptsOverflowMenuAndCountsIt(): void
    {
        $menu = OverflowMenu::new()->addGroup(OverflowMenuGroup::new()->addComponent(MenuActionItem::new('Edit')->setCustomId('edit')));
        $section = SectionV2::new()
            ->addComponent('Actions')
            ->setLeadingAccessory(Thumbnail::new('https://example.com/1.png'))
            ->setTrailingAccessory($menu);

        $builder = MessageBuilder::new()->addComponent($section);
        $body = json_decode(json_encode($builder), true);

        $this->assertSame(Message::FLAG_IS_COMPONENTS_V2, $body['flags'] & Message::FLAG_IS_COMPONENTS_V2);
        $this->assertSame(25, $body['components'][0]['trailing_accessory']['type']);
        // section + text + thumbnail + menu + item
        $this->assertSame(5, $builder->countTotalComponents());
    }

    public function testCanNestInContainerAndCollapsible(): void
    {
        $section = SectionV2::new()->addComponent('Nested');

        $container = Container::new()->addComponent($section);
        $this->assertSame([$section], $container->getComponents());

        $item = CollapsibleItem::new('Dex')->addComponent($section);
        $this->assertInstanceOf(Collapsible::class, Collapsible::new()->addItem($item));
    }

    public function testPayloadHydratesTypedParts(): void
    {
        $body = [
            'id' => '100',
            'channel_id' => '20',
            'flags' => Message::FLAG_IS_COMPONENTS_V2,
            'components' => [[
                'type' => 29,
                'components' => [['type' => 10, 'content' => 'Pikachu']],
                'leading_accessory' => ['type' => 11, 'media' => ['url' => 'https://example.com/25.png']],
                'trailing_accessory' => ['type' => 2, 'style' => 2, 'custom_id' => 'dex_25', 'label' => 'Details'],
            ]],
        ];

        $message = getMockDiscord()->getFactory()->part(Message::class, (array) json_decode(json_encode($body)), true);
        $part = $message->components->first();

        $this->assertInstanceOf(SectionV2Part::class, $part);
        $this->assertInstanceOf(ThumbnailPart::class, $part->leading_accessory);
        $this->assertSame($part->leading_accessory, $part->leading_accessory);
        $this->assertInstanceOf(ButtonPart::class, $part->trailing_accessory);
        $this->assertSame('dex_25', $part->trailing_accessory->custom_id);
        $this->assertSame(4, MessageBuilder::fromPart($message)->countTotalComponents());
    }

    public function testPartWithoutAccessories(): void
    {
        $part = getMockDiscord()->getFactory()->part(SectionV2Part::class, [
            'type' => 29,
            'components' => [['type' => 10, 'content' => 'Plain']],
            'trailing_accessory' => ['type' => 25, 'groups' => []],
        ], true);

        $this->assertNull($part->leading_accessory);
        $this->assertInstanceOf(OverflowMenuPart::class, $part->trailing_accessory);
    }
}
