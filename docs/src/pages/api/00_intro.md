---
title: "Intro"
---

DiscordPHP is a wrapper for the Discord REST, WebSocket and Voice APIs. Built on top of [ReactPHP](https://reactphp.org/) components. This documentation is based off the latest release.

This documentation page will be moved to class reference. You can now access it [here](http://discord-php.github.io/DiscordPHP/guide/).

### Requirements

- PHP 8.1.2+ CLI
    - Will not run on a webserver (FPM, CGI), you must run through CLI. A bot is a long-running process.
    - x86 (32-bit) PHP requires ext-gmp extension enabled for handling new Permission values.
- `ext-json` for JSON parsing.
- `ext-zlib` for gateway packet compression.

#### Recommended Extensions

- One of `ext-uv`, `ext-ev` or `ext-event` (in order of preference) for a faster, and more performant event loop.
- `ext-mbstring` if you may handle non-english characters.
- `ext-gmp` if running 32-bit PHP.

#### Voice Requirements

- [DiscordPHP-Voice](https://github.com/discord-php/DiscordPHP-Voice) (`discord-php-helpers/voice`, installed with DiscordPHP)
- 64-bit PHP 8.3 or higher
- `ext-ffi` and `ext-sodium` for native bindings and voice encryption.
- `libdave` for Discord's end-to-end voice encryption.
- FFmpeg
- Optional zero-dependency [Rigmesh integration](https://github.com/discord-php/DiscordPHP-Voice/blob/main/docs/RIGMESH.md) for local audio bridging and fail-soft TTS/transcode offload.

### Development Environment Recommendations

We recommend using an editor with support for the [Language Server Protocol](https://microsoft.github.io/language-server-protocol/).
A list of supported editors can be found [here](https://microsoft.github.io/language-server-protocol/implementors/servers/).
Here are some commonly used editors:

- Visual Studio Code (built-in LSP support)
- Vim/Neovim (with the [coc.nvim](https://github.com/neoclide/coc.nvim) plugin for LSP support)
- PHPStorm (built-in PHP support)

We recommend installing [PHP Intelephense](https://intelephense.com/) alongside your LSP-equipped editor for code completion alongside other helpful features. There is no need to pay for the premium features, the free version will suffice.

### Installation

Installation requires [Composer](https://getcomposer.org).

To install the latest release:

```shell
> composer require team-reflex/discord-php
```

If you would like to run on the latest `master` branch:

```shell
> composer require team-reflex/discord-php dev-master
```

`master` can be substituted for any other branch name to install that branch.

### Key Tips

As Discord is a real-time application, events come frequently and it is vital that your code does not block the ReactPHP event loop.
Most, if not all, functions return promises, therefore it is vital that you understand the concept of asynchronous programming with promises.
You can learn more about ReactPHP promises [here](https://reactphp.org/promise/).

### Help

If you need any help, feel free to join the [PHP Discorders](https://discord.gg/dphp) Discord and someone should be able to give you a hand. We are a small community so please be patient if someone can't help you straight away.

### Contributing

All contributions are welcome through pull requests in our GitHub repository. At the moment we would love contributions towards:

- Unit testing
- Documentation
