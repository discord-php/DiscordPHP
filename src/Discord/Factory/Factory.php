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

namespace Discord\Factory;

use Discord\Discord;
use Discord\Parts\Part;
use Discord\Repository\AbstractRepository;

/**
 * Exposes an interface to build part objects without the other requirements.
 *
 * @since 4.0.0
 */
class Factory
{
    /**
     * The Discord client.
     *
     * @var Discord Client.
     */
    protected $discord;

    /**
     * Constructs a factory.
     *
     * @param Discord $discord The Discord client.
     */
    public function __construct(Discord $discord)
    {
        $this->discord = $discord;
    }

    /**
     * Creates an object.
     *
     * @param string $class   The class to build.
     * @param mixed  $data    Data to create the object.
     * @param bool   $created Whether the object is created (if part).
     *
     * @return Part|AbstractRepository The object.
     * @throws \Exception
     *
     * @deprecated 10.37.4 Use `Factory::part()` or `Factory::repository()`
     */
    #[\NoDiscard('Returns the constructed instance; use or return it.')]
    public function create(string $class, $data = [], bool $created = false)
    {
        if (! is_array($data)) {
            $data = (array) $data;
        }

        switch (true) {
            case is_subclass_of($class, Part::class):
            case strpos($class, 'Discord\\Parts') !== false:
                $object = $this->part($class, $data, $created);
                break;

            case is_subclass_of($class, AbstractRepository::class):
            case strpos($class, 'Discord\\Repository') !== false:
                $object = $this->repository($class, $data);
                break;

            default:
                throw new \Exception('The class '.$class.' is not a Part or a Repository.');
        }

        return $object;
    }

    /**
     * Creates a part.
     *
     * @param string $class   The class to build.
     * @param array  $data    Data to create the object.
     * @param bool   $created Whether the object is created (if part).
     *
     * @return Part The part.
     */
    #[\NoDiscard('Returns the constructed instance; use or return it.')]
    public function part(string $class, array $data = [], bool $created = false): Part
    {
        return new $class($this->discord, $data, $created);
    }

    /**
     * Creates a repository.
     *
     * @param string $class The class to build.
     * @param array  $data  Data to create the object.
     *
     * @return AbstractRepository The repository.
     */
    #[\NoDiscard('Returns the constructed instance; use or return it.')]
    public function repository(string $class, array $data = []): AbstractRepository
    {
        return new $class($this->discord, $data);
    }
}
