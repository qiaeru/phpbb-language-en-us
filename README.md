# American English language pack for [phpBB](https://www.phpbb.com/) 3.3

[![Validation](https://github.com/qiaeru/phpbb-language-en-us/actions/workflows/validation.yml/badge.svg)](https://github.com/qiaeru/phpbb-language-en-us/actions/workflows/validation.yml)

This pack localizes the phpBB 3.3 forum software for American English. phpBB ships in British English. The pack switches it to US spelling ("color," "authorize," "canceled") and US date formats ("January 1st, 2007, 1:37 pm"), and fixes grammar mistakes and clumsy wording in the original text.

## Information

This release supports:

- [phpBB 3.3.19](https://github.com/phpbb/phpbb/releases/tag/release-3.3.19), plus the strings the [3.3.x branch](https://github.com/phpbb/phpbb/tree/3.3.x) has added since
  - Bundled extension:
    - [VigLink](https://github.com/phpbb-extensions/viglink)

## Installation

1. Download the latest archive from [the releases page](https://github.com/qiaeru/phpbb-language-en-us/releases) or from [phpBB.com](https://www.phpbb.com/customise/db/translation/american_english/).
2. Extract the archive and upload the `language/`, `styles/`, and `ext/` directories to the root of your phpBB installation, merging them with the existing folders.
3. In the Administration Control Panel, go to **Customize**, then **Language packs**, and install **American English**.

## Building

The pack is generated from phpBB's British English files. To rebuild it, check out [phpBB](https://github.com/phpbb/phpbb) at the commit or tag in `extra.phpbb-ref` of `composer.json`, clone [VigLink](https://github.com/phpbb-extensions/viglink), then run:

```sh
php bin/americanize.php <phpbb-checkout> <viglink-checkout>
```

## Support the project

If this language pack is useful to you, you can support its maintenance:

- [GitHub Sponsors](https://github.com/sponsors/qiaeru)
- [Ko-fi](https://ko-fi.com/qiaeru)

## License

Distributed under the GNU General Public License 2.0. See [the license terms](https://github.com/qiaeru/phpbb-language-en-us/blob/main/LICENSE).
