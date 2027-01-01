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

namespace Discord\WebSockets\Events;

use Discord\Enums\InteractionType;
use Discord\Helpers\RegisteredCommand;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Interactions\ApplicationCommand;
use Discord\Parts\Interactions\ApplicationCommandAutocomplete;
use Discord\Parts\Interactions\Interaction;
use Discord\Parts\Interactions\Request\ApplicationCommandData;
use Discord\Parts\Interactions\Request\Option as RequestOption;
use Discord\Repository\Guild\MemberRepository;
use Discord\WebSockets\Event;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#interaction-create
 *
 * @since 6.0.0
 */
class InteractionCreate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var Interaction */
        $interaction = $this->factory->part(InteractionType::classFor($data->type ?? null), (array) $data, true);

        // `resolved->users` are already hydrated User parts — cache them as-is.
        // `create()`/`fill()` here would `(array)`-cast a part and lose its id.
        foreach ($interaction->data->resolved->users ?? [] as $snowflake => $user) {
            if (! $this->discord->users->get('id', $snowflake)) {
                $this->discord->users->pushItem($user);
            }
        }

        if ($interaction->member) {
            // Do not load guild from cache as it may delay interaction codes.
            /** @var ?Guild $guild */
            if ($guild = $this->discord->guilds->offsetGet($interaction->guild_id)) {
                /** @var Guild $guild */
                $members = $guild->members;

                // From the raw payload: `(array)` on a hydrated Member has none of its attributes.
                $resolved = $data->data->resolved ?? null;
                foreach ($resolved->members ?? [] as $snowflake => $member) {
                    if (isset($resolved->users->{$snowflake})) {
                        $this->cacheMember($members, ['user' => $resolved->users->{$snowflake}] + (array) $member);
                    }
                }

                $this->cacheMember($members, (array) $data->member);
            }

            // User caching from member — pass the raw gateway payload, not the
            // hydrated part (cacheUser expects `$data->member->user`).
            if (isset($data->member->user)) {
                $this->cacheUser($data->member->user);
            }
        }

        // User caching from a DM interaction. `$data->user` is absent for guild
        // interactions, so this does not double up with the member branch above.
        if (isset($data->user)) {
            $this->cacheUser($data->user);
        }

        if ($interaction->entitlements) {
            foreach ($interaction->entitlements as $entitlement) {
                if ($entitlementPart = $this->discord->application->entitlements->get('id', $entitlement->id)) {
                    $entitlementPart->fill((array) $entitlement);
                } else {
                    $this->discord->application->entitlements->set($entitlement->id, $this->discord->application->entitlements->create($entitlement, true));
                }
            }
        }

        if ($interaction instanceof ApplicationCommand || $interaction instanceof ApplicationCommandAutocomplete) {
            /** @var ApplicationCommandData $command */
            $command = $interaction->data;
            if (isset($this->discord->application_commands[$command->name])) {
                $interaction instanceof ApplicationCommand
                    ? $this->discord->application_commands[$command->name]->execute($command->options ?? [], $interaction)
                    : $this->checkCommand($this->discord->application_commands[$command->name], $command->options ?? [], $interaction);
            }
        }

        return $interaction;
    }

    /**
     * Recursively checks and handles command options for an interaction.
     *
     * @param RegisteredCommand                                    $command     The command or subcommand to check.
     * @param ExCollectionInterface<RequestOption>|RequestOption[] $options     The list of options to process.
     * @param ApplicationCommand|ApplicationCommandAutocomplete    $interaction The interaction instance from Discord.
     *
     * @return bool Returns true if a suggestion was triggered, otherwise false.
     */
    protected function checkCommand(RegisteredCommand $command, iterable $options, Interaction $interaction): bool
    {
        foreach ($options as $option) {
            /** @var ?RegisteredCommand $subCommand */
            if ($subCommand = $command->getSubCommand($option->name)) {
                if ($option->focused) {
                    return $subCommand->suggest($interaction, $option);
                }
                if (is_iterable($option->options)) {
                    return $this->checkCommand($subCommand, $option->options, $interaction);
                }
            } elseif ($option->focused) {
                return $command->suggest($interaction, $option);
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    protected function cacheMember(MemberRepository $members, array $memberdata): void
    {
        if (! $id = $memberdata['user']->id ?? $memberdata['id'] ?? null) {
            return;
        }

        // These are for the channel of the interaction, not the member's own
        unset($memberdata['permissions']);

        // Do not load members from cache as it may delay interaction codes.
        if ($member = $members->offsetGet($id)) {
            $member->fill($memberdata);
        } else {
            $members->pushItem($members->create($memberdata, true));
        }
    }
}
