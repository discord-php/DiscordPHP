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

namespace Discord\Enums;

/**
 * Message types.
 *
 * Each case mirrors a `Message::TYPE_DEFAULT`-style class constant, which is derived from it.
 *
 * @link https://docs.discord.com/developers/resources/message#message-object-message-types
 *
 * @since 11.0.0
 */
enum MessageType: int
{
    case Default = 0;
    case RecipientAdd = 1;
    case RecipientRemove = 2;
    case Call = 3;
    case ChannelNameChange = 4;
    case ChannelIconChange = 5;
    case ChannelPinnedMessage = 6;
    case UserJoin = 7;
    case GuildBoost = 8;
    case GuildBoostTier1 = 9;
    case GuildBoostTier2 = 10;
    case GuildBoostTier3 = 11;
    case ChannelFollowAdd = 12;
    case GuildDiscoveryDisqualified = 14;
    case GuildDiscoveryRequalified = 15;
    case GuildDiscoveryGracePeriodInitialWarning = 16;
    case GuildDiscoveryGracePeriodFinalWarning = 17;
    case ThreadCreated = 18;
    case Reply = 19;
    case ChatInputCommand = 20;
    case ThreadStarterMessage = 21;
    case GuildInviteReminder = 22;
    case ContextMenuCommand = 23;
    case AutoModerationAction = 24;
    case RoleSubscriptionPurchase = 25;
    case InteractionPremiumUpsell = 26;
    case StageStart = 27;
    case StageEnd = 28;
    case StageSpeaker = 29;
    case StageTopic = 31;
    case GuildApplicationPremiumSubscription = 32;
    case GuildIncidentAlertModeEnabled = 36;
    case GuildIncidentAlertModeDisabled = 37;
    case GuildIncidentReportRaid = 38;
    case GuildIncidentReportFalseAlarm = 39;
    case PurchaseNotification = 44;
    case PollResult = 46;
    case EmojiAdded = 63;
    case PremiumGroupInvite = 64;
}
