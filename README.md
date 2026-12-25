DiscordPHP
====
[![Latest Stable Version](https://poser.pugx.org/team-reflex/discord-php/v)](https://packagist.org/packages/team-reflex/discord-php) [![Latest Unstable Version](https://poser.pugx.org/team-reflex/discord-php/v/unstable)](https://packagist.org/packages/team-reflex/discord-php) [![Total Downloads](https://poser.pugx.org/team-reflex/discord-php/downloads)](https://packagist.org/packages/team-reflex/discord-php) [![PHP Version Require](https://poser.pugx.org/team-reflex/discord-php/require/php)](https://packagist.org/packages/team-reflex/discord-php)

[![PHP Discorders](https://discord.com/api/guilds/115233111977099271/widget.png?style=banner1)](https://discord.gg/dphp)

A wrapper for the official [Discord](https://discordapp.com) REST, gateway and voice APIs. Documentation is [available here](http://discord-php.github.io/DiscordPHP), albeit limited at the moment, as well as a [class reference](https://discord-php.github.io/DiscordPHP/guide). Feel free to ask questions in the Discord server above.

For testing and stability it would be greatly appreciated if you were able to add our test bot to your server. We don't store any data - the bot simply idles and does not interact with anyone and is used to test stability with large numbers of guilds. You can invite the bot [here.](https://discord.com/oauth2/authorize?client_id=157746770539970560&scope=bot)

## Cache Interface (experimental)
> **Warning**
> This branch contains an experimental feature, do not use it in production! See [the wiki page for more information](https://github.com/discord-php/DiscordPHP/wiki/Cache-Interface) on how to set it up.

## FAQ

1. Can I run DiscordPHP on a webserver (e.g. Apache, nginx)?
    - No, DiscordPHP will only run in CLI. If you want to have an interface for your bot you can integrate [react/http](https://github.com/ReactPHP/http) with your bot and run it through CLI.
2. PHP is running out of memory?
	- Try unlimit your PHP memory using `ini_set('memory_limit', '-1');`.

## Framework Integrations

While DiscordPHP is framework-agnostic and designed to run directly in CLI environments, there are community-maintained integrations available for popular frameworks:

- **[laracord/laracord](https://github.com/laracord/laracord)** — A Laravel integration for DiscordPHP, providing service container bindings, configuration helpers, and a more Laravel-native development experience.

Laracord is maintained independently and is not part of the DiscordPHP core project.

## Getting Started

Before you start using this Library, you **need** to know how PHP, Event Loops, and Promises work. This is a fundamental requirement before you start. Without this knowledge, you will only suffer.

### Requirements

- [PHP 8.1.2](https://php.net) or higher (latest version recommended)
	- x86 (32-bit) PHP requires [`ext-gmp`](https://www.php.net/manual/en/book.gmp.php) enabled.
- [`ext-json`](https://www.php.net/manual/en/book.json.php)
- [`ext-zlib`](https://www.php.net/manual/en/book.zlib.php)

#### Recommended Extensions

- One of [`ext-uv`](https://github.com/amphp/ext-uv) (recommended), `ext-ev` or `ext-event` for a faster, and more performant event loop.
- [`ext-mbstring`](https://www.php.net/manual/en/book.mbstring.php) if handling non-latin characters.

#### Voice Requirements

- [DiscordPHP-Voice](https://github.com/discord-php/DiscordPHP-Voice) (`discord-php-helpers/voice`, installed with DiscordPHP)
- 64-bit PHP 8.3 or higher
- [`ext-ffi`](https://www.php.net/manual/en/book.ffi.php) and [`ext-sodium`](https://www.php.net/manual/en/book.sodium.php)
- `libdave` (for Discord's end-to-end encrypted voice/video calls)
- FFmpeg
- Optional zero-dependency [Rigmesh integration](https://github.com/discord-php/DiscordPHP-Voice/blob/main/docs/RIGMESH.md) for local audio bridging and fail-soft TTS/transcode offload (see also `guide/rigmesh.rst`).

### Windows and SSL

Unfortunately PHP on Windows does not have access to the Windows Certificate Store. This is an issue because TLS gets used and as such certificate verification gets applied (turning this off is **not** an option).

You will notice this issue by your script exiting immediately after one loop turn without any errors.

As such users of this library need to download a [Certificate Authority extract](https://curl.haxx.se/docs/caextract.html) from the cURL website.<br>
The path to the caextract must be set in the [`php.ini`](https://secure.php.net/manual/en/openssl.configuration.php) for `openssl.cafile`.

### Installing DiscordPHP

DiscordPHP is installed using [Composer](https://getcomposer.org).

1. Run `composer require team-reflex/discord-php`. This will install the latest stable release.
	- If you would like, you can also install the development branch by running `composer require team-reflex/discord-php dev-master`.
2. Include the Composer autoload file at the top of your main file:
	- `include __DIR__.'/vendor/autoload.php';`
3. Make a bot!

### Basic Example

```php
<?php

include __DIR__.'/vendor/autoload.php';

use Discord\Discord;
use Discord\Parts\Channel\Message\Message;
use Discord\WebSockets\Intents;
use Discord\WebSockets\Event;

$discord = new Discord([
    'token' => 'bot-token',
    'intents' => Intents::getDefaultIntents()
//      | Intents::MESSAGE_CONTENT, // Note: MESSAGE_CONTENT is privileged, see https://dis.gd/mcfaq
]);

$discord->on('init', function (Discord $discord) {
    $discord->logger->info("Bot is ready!");

    // Listen for messages.
    $discord->on(Event::MESSAGE_CREATE, function (Message $message, Discord $discord) {
        // Note: MESSAGE_CONTENT intent must be enabled to get the content if the bot is not mentioned/DMed.
        $discord->logger->info("{$message->author->username}: {$message->content}");
    });
});

$discord->run();
```

See [examples folder](examples) for more.

## Documentation

Documentation for the latest version can be found [here](//discord-php.github.io/DiscordPHP/guide). Community contributed tutorials can be found on the [wiki](//github.com/discord-php/DiscordPHP/wiki).

## Discord's documentation in your editor (MCP)

Discord serves its developer documentation as an [MCP server](https://modelcontextprotocol.io) at `https://docs.discord.com/mcp`. Connected to your editor's AI assistant, it lets the assistant search and read Discord's current documentation (gateway events, REST routes, voice, interactions and the change log) while it works on your bot, instead of relying on what the model remembers. The server is public and read-only: there is nothing to install, and no sign-in or token.

It provides three tools:

- `search_documentation_discord` searches the documentation.
- `query_docs_filesystem_documentation_discord` reads pages directly, with commands such as `tree / -L 2`, `cat /developers/topics/voice-connections.mdx` or `rg -i "seq_ack" /developers`.
- `submit_feedback` reports a page that is wrong or out of date to Discord's documentation team.

### VS Code Insiders

The same steps work in VS Code: use `code` instead of `code-insiders`, and the VS Code install link. It is Chat, in agent mode, that calls the tools.

1. Add the server in whichever way suits you. Each one adds a server named `discord-docs`.
   - **Install link:** [![Install in VS Code Insiders](https://img.shields.io/badge/VS_Code_Insiders-Install_discord--docs-24bfa5?style=flat-square&logo=visualstudiocode&logoColor=white)](https://insiders.vscode.dev/redirect/mcp/install?name=discord-docs&config=%7B%22type%22%3A%22http%22%2C%22url%22%3A%22https%3A%2F%2Fdocs.discord.com%2Fmcp%22%7D&quality=insiders) [![Install in VS Code](https://img.shields.io/badge/VS_Code-Install_discord--docs-0098FF?style=flat-square&logo=visualstudiocode&logoColor=white)](https://vscode.dev/redirect/mcp/install?name=discord-docs&config=%7B%22type%22%3A%22http%22%2C%22url%22%3A%22https%3A%2F%2Fdocs.discord.com%2Fmcp%22%7D). Your browser asks to open VS Code, which then asks you to confirm.
   - **Command Palette:** run **MCP: Add Server...**, choose **HTTP**, enter `https://docs.discord.com/mcp`, name it `discord-docs`, and choose **Global** to have it in every workspace.
   - **Command line**, which adds it to your user profile. On Windows `code-insiders` is a `.cmd` script, so PowerShell (5.1 and 7 alike) and Command Prompt need the quotes inside the JSON escaped:
     ```powershell
     # PowerShell
     code-insiders --add-mcp '{\"name\":\"discord-docs\",\"type\":\"http\",\"url\":\"https://docs.discord.com/mcp\"}'
     ```
     ```bat
     :: Command Prompt
     code-insiders --add-mcp "{\"name\":\"discord-docs\",\"type\":\"http\",\"url\":\"https://docs.discord.com/mcp\"}"
     ```
     ```bash
     # bash or zsh: Linux, macOS, WSL, Git Bash
     code-insiders --add-mcp '{"name":"discord-docs","type":"http","url":"https://docs.discord.com/mcp"}'
     ```
   - **By hand:** run **MCP: Open User Configuration**, or create `.vscode/mcp.json` in your project to share the server with everyone working on it, and add:
     ```json
     {
         "servers": {
             "discord-docs": {
                 "type": "http",
                 "url": "https://docs.discord.com/mcp"
             }
         }
     }
     ```
2. Open the Chat view and switch to **Agent** mode.
3. VS Code starts the server the first time a request needs it. To start it yourself, select **Start** above `discord-docs` in `mcp.json`, or run **MCP: List Servers**. Confirm that you trust the server if VS Code asks.
4. Select **Configure Tools** in the chat input. `discord-docs` should be listed with its three tools, enabled.
5. Ask away, for example: *"Using Discord's documentation, what does a voice gateway Resume need since voice gateway version 8?"* To make sure a prompt uses the server, type `#` in the chat input and pick `discord-docs` or one of its tools.

If the tools don't appear, run **MCP: List Servers**, choose `discord-docs` and select **Show Output** to see why. VS Code has to be able to reach `https://docs.discord.com` over HTTPS.

Other editors and agents that support MCP over HTTP use the same URL. For example, in Claude Code: `claude mcp add --transport http discord-docs https://docs.discord.com/mcp`.

## Contributing

We are open to contributions. However, please make sure you follow our coding standards (PSR-4 autoloading and custom styling). Please run php-cs-fixer before opening a pull request by running `composer run-script cs`.

## License

MIT License, &copy; David Cole and other contributers 2016-present.

## Stargazers over time
[![Stargazers over time](https://starchart.cc/discord-php/DiscordPHP.svg?variant=adaptive)](https://starchart.cc/discord-php/DiscordPHP)
