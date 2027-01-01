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
     * Whether child repositories of parts are created as lazy ghosts.
     *
     * @see self::lazyRepository()
     *
     * @since 11.0.0
     */
    public bool $lazyRepositories = true;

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

    /**
     * Creates a repository as a PHP 8.4 lazy ghost.
     *
     * The returned object is already an instance of `$class`, but its constructor
     * (HTTP/factory wiring and the cache wrapper) only runs the first time one of
     * its properties is read or written, for example on `count()`, `get()`,
     * `cache` access or iteration. Until then it costs a bare object shell.
     * When {@see self::$lazyRepositories} is false this is the same as
     * {@see self::repository()}.
     *
     * @param string $class The class to build.
     * @param array  $data  Data to create the object.
     *
     * @return AbstractRepository The repository, possibly uninitialized.
     *
     * @since 11.0.0
     */
    #[\NoDiscard('Returns the constructed instance; use or return it.')]
    public function lazyRepository(string $class, array $data = []): AbstractRepository
    {
        if (! $this->lazyRepositories) {
            return $this->repository($class, $data);
        }

        static $classes = [], $discordProperty, $varsProperty, $initializer;

        $discordProperty ??= new \ReflectionProperty(AbstractRepository::class, 'discord');
        $varsProperty ??= new \ReflectionProperty(AbstractRepository::class, 'vars');
        // One shared initializer: a closure per ghost would cost more memory than it saves.
        // The constructor arguments are stashed in the ghost's own properties instead.
        $initializer ??= \Closure::bind(static function (AbstractRepository $repository): void {
            $repository->__construct($repository->discord, $repository->vars);
        }, null, AbstractRepository::class);

        $ghost = ($classes[$class] ??= new \ReflectionClass($class))->newLazyGhost($initializer);
        $discordProperty->setRawValueWithoutLazyInitialization($ghost, $this->discord);
        $varsProperty->setRawValueWithoutLazyInitialization($ghost, $data);

        return $ghost;
    }
}
