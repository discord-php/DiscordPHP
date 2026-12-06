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

use Discord\Builders\Components\ActionRow;
use Discord\Builders\Components\Button;
use Discord\Builders\Components\Collapsible;
use Discord\Builders\Components\CollapsibleItem;
use Discord\Builders\Components\ComponentObject;
use Discord\Builders\Components\Container;
use Discord\Builders\Components\TextDisplay;
use Discord\Builders\Components\Thumbnail;
use Discord\Builders\MessageBuilder;
use Discord\Parts\Channel\Message\Collapsible as CollapsiblePart;
use Discord\Parts\Channel\Message\CollapsibleItem as CollapsibleItemPart;
use Discord\Parts\Channel\Message\Container as ContainerPart;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\TextDisplay as TextDisplayPart;

final class CollapsibleTest extends DiscordTestCase
{
    public function testSerializesItems()
    {
        $collapsible = Collapsible::new()
            ->addItem(CollapsibleItem::new('Rules', 'Read me', true)->addComponent(TextDisplay::new('Be nice')))
            ->addItem('FAQ', null, false, [TextDisplay::new('Ask away')]);

        $this->assertSame(ComponentObject::TYPE_COLLAPSIBLE, $collapsible->getType());
        $this->assertSame(24, ComponentObject::TYPE_COLLAPSIBLE);
        $this->assertSame(Collapsible::class, ComponentObject::TYPES[24]);

        $json = json_decode(json_encode($collapsible), true);

        $this->assertSame([
            'type' => 24,
            'items' => [
                [
                    'label' => 'Rules',
                    'components' => [['type' => 10, 'content' => 'Be nice']],
                    'description' => 'Read me',
                    'expanded' => true,
                ],
                [
                    'label' => 'FAQ',
                    'components' => [['type' => 10, 'content' => 'Ask away']],
                ],
            ],
        ], $json);
    }

    public function testInteractiveComponentIsWrappedInActionRow()
    {
        $item = CollapsibleItem::new('Actions')->addComponent(Button::new(Button::STYLE_PRIMARY, 'go')->setLabel('Go'));

        $this->assertInstanceOf(ActionRow::class, $item->getComponents()[0]);
    }

    public function testRejectsInvalidChildComponent()
    {
        $this->expectException(\InvalidArgumentException::class);

        CollapsibleItem::new('Bad')->addComponent(Thumbnail::new('https://example.com/a.png'));
    }

    public function testRejectsMoreThanTenItems()
    {
        $collapsible = Collapsible::new();

        for ($i = 0; $i < 10; $i++) {
            $collapsible->addItem('Item '.$i, null, false, [TextDisplay::new('x')]);
        }

        $this->expectException(\OverflowException::class);

        $collapsible->addItem('Item 11', null, false, [TextDisplay::new('x')]);
    }

    public function testEmptyCollapsibleCannotSerialize()
    {
        $this->expectException(\DomainException::class);

        json_encode(Collapsible::new(), JSON_THROW_ON_ERROR);
    }

    public function testEmptyItemCannotSerialize()
    {
        $this->expectException(\DomainException::class);

        json_encode(CollapsibleItem::new('Empty'), JSON_THROW_ON_ERROR);
    }

    public function testCanBePlacedInContainerAndSetsComponentsV2Flag()
    {
        $collapsible = Collapsible::new()->addItem('A', null, false, [TextDisplay::new('a')]);

        $container = Container::new()->addComponent($collapsible);
        $this->assertSame([$collapsible], $container->getComponents());

        $builder = MessageBuilder::new()->addComponent(Collapsible::new()->addItem('B', null, false, [TextDisplay::new('b')]));
        $this->assertSame(Message::FLAG_IS_COMPONENTS_V2, $builder->getFlags() & Message::FLAG_IS_COMPONENTS_V2);
    }

    public function testPartHydratesItemsAndChildComponents()
    {
        $factory = getMockDiscord()->getFactory();

        $container = $factory->part(ContainerPart::class, [
            'type' => 17,
            'components' => [[
                'type' => 24,
                'id' => 2,
                'items' => [[
                    'label' => 'Rules',
                    'description' => 'Read me',
                    'expanded' => true,
                    'components' => [['type' => 10, 'id' => 3, 'content' => 'Be nice']],
                ]],
            ]],
        ], true);

        $collapsible = $container->components->first();
        $this->assertInstanceOf(CollapsiblePart::class, $collapsible);

        $item = $collapsible->items->first();
        $this->assertInstanceOf(CollapsibleItemPart::class, $item);
        $this->assertSame('Rules', $item->label);
        $this->assertSame('Read me', $item->description);
        $this->assertTrue($item->expanded);

        $text = $item->components->first();
        $this->assertInstanceOf(TextDisplayPart::class, $text);
        $this->assertSame('Be nice', $text->content);
    }
}
