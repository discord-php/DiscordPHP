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

use Discord\Builders\Components\ColorPicker;
use Discord\Builders\Components\ComponentObject;
use Discord\Builders\Components\Label;
use Discord\Builders\Components\Thumbnail;
use Discord\Parts\Channel\Message\ColorPicker as ColorPickerPart;
use Discord\Parts\Channel\Message\Label as LabelPart;
use Discord\Parts\Channel\Message\Section as SectionPart;
use Discord\Parts\Channel\Message\Thumbnail as ThumbnailPart;

final class ColorPickerAndThumbnailSizeTest extends DiscordTestCase
{
    public function testColorPickerSerializes()
    {
        $picker = ColorPicker::new('fav_color', 0x5865F2)->setRequired(false);

        $this->assertSame(28, ComponentObject::TYPE_COLOR_PICKER);
        $this->assertSame(ColorPicker::class, ComponentObject::TYPES[28]);
        $this->assertSame(['Modal'], ColorPicker::USAGE);

        $this->assertSame([
            'type' => 28,
            'custom_id' => 'fav_color',
            'required' => false,
            'default' => 0x5865F2,
        ], json_decode(json_encode($picker), true));
    }

    public function testColorPickerMinimalSerialization()
    {
        $json = json_decode(json_encode(ColorPicker::new('c')), true);

        $this->assertSame(['type' => 28, 'custom_id' => 'c'], $json);
    }

    public function testColorPickerRequiredDefaultsToTrue()
    {
        $this->assertTrue(ColorPicker::new('c')->isRequired());
        $this->assertFalse(ColorPicker::new('c')->setRequired(false)->isRequired());
        $this->assertTrue(ColorPicker::new('c')->setRequired(false)->setRequired(null)->isRequired());

        $factory = getMockDiscord()->getFactory();
        $this->assertTrue($factory->part(ColorPickerPart::class, ['type' => 28, 'custom_id' => 'c'], true)->required);
        $this->assertFalse($factory->part(ColorPickerPart::class, ['type' => 28, 'custom_id' => 'c', 'required' => false], true)->required);
    }

    public function testColorPickerAcceptsHexStrings()
    {
        $this->assertSame(0xFF0000, ColorPicker::new('a', '#FF0000')->getDefault());
        $this->assertSame(0x00ff7f, ColorPicker::new('b', '00ff7f')->getDefault());
        $this->assertSame(0x123456, ColorPicker::new('c', '0x123456')->getDefault());
        $this->assertNull(ColorPicker::new('d')->setDefault(0x111111)->setDefault(null)->getDefault());
    }

    public function testColorPickerRejectsOutOfRange()
    {
        $this->expectException(\OutOfRangeException::class);

        ColorPicker::new('a', 0x1000000);
    }

    public function testColorPickerRejectsBadHex()
    {
        $this->expectException(\InvalidArgumentException::class);

        ColorPicker::new('a', '#FFF');
    }

    public function testColorPickerInsideLabel()
    {
        $label = Label::new('Pick a color', ColorPicker::new('color'));
        $json = json_decode(json_encode($label), true);

        $this->assertSame(['type' => 28, 'custom_id' => 'color'], $json['component']);
    }

    public function testColorPickerPartHydratesFromModalSubmit()
    {
        $factory = getMockDiscord()->getFactory();

        $label = $factory->part(LabelPart::class, [
            'type' => 18,
            'id' => 1,
            'component' => ['type' => 28, 'id' => 2, 'custom_id' => 'color', 'value' => 0xABCDEF],
        ], true);

        $picker = $label->component;
        $this->assertInstanceOf(ColorPickerPart::class, $picker);
        $this->assertSame('color', $picker->custom_id);
        $this->assertSame(0xABCDEF, $picker->value);
    }

    public function testThumbnailSizeSerializes()
    {
        $thumbnail = Thumbnail::new('https://example.com/a.png')->setSize(Thumbnail::SIZE_SMALL);

        $this->assertSame(Thumbnail::SIZE_SMALL, $thumbnail->getSize());
        $this->assertSame(4, json_decode(json_encode($thumbnail), true)['size']);
    }

    public function testThumbnailSizeOmittedByDefault()
    {
        $json = json_decode(json_encode(Thumbnail::new('https://example.com/a.png')), true);

        $this->assertArrayNotHasKey('size', $json);
    }

    public function testThumbnailLargeResponsiveIsSerialized()
    {
        $json = json_decode(json_encode(Thumbnail::new('https://example.com/a.png')->setSize(Thumbnail::SIZE_LARGE_RESPONSIVE)), true);

        $this->assertSame(0, $json['size']);
    }

    public function testThumbnailRejectsUnknownSize()
    {
        $this->expectException(\InvalidArgumentException::class);

        Thumbnail::new('https://example.com/a.png')->setSize(5);
    }

    public function testThumbnailPartReadsSize()
    {
        $factory = getMockDiscord()->getFactory();

        $section = $factory->part(SectionPart::class, [
            'type' => 9,
            'components' => [['type' => 10, 'content' => 'hi']],
            'accessory' => ['type' => 11, 'media' => ['url' => 'https://example.com/a.png'], 'size' => 3],
        ], true);

        $this->assertInstanceOf(ThumbnailPart::class, $section->accessory);
        $this->assertSame(3, $section->accessory->size);
    }
}
