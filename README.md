# WhatsApp Button for Bludit

A button in the corner of your site that opens a WhatsApp chat with you. The first message is already written and names the page the visitor is on, so you know what the question is about.

It is a plain link. It loads no script, asks no other server for anything, sets no cookie and follows no one.

![The button on a site made with Bludit](https://raw.githubusercontent.com/arabybot/bludit-whatsapp-button/main/.github/site.png)

## Install

1. Download [whatsapp-button.zip](https://github.com/arabybot/bludit-whatsapp-button/releases/latest/download/whatsapp-button.zip) and unpack it.
2. Upload the folder `whatsapp-button` to `bl-plugins`.
3. Turn it on in **Plugins** and write your WhatsApp number in its settings.

Works with Bludit 3.16 to 3.22 and PHP 7.4 or later. It also runs on the coming version 4.

## Settings

![The settings of the plugin in the admin area of Bludit](https://raw.githubusercontent.com/arabybot/bludit-whatsapp-button/main/.github/settings.png)

| Setting | What it is |
| --- | --- |
| Your WhatsApp number | With the country code first: `+20 100 123 4567`. A number without it opens no chat, so the plugin says so instead of showing the button |
| The first message | `{title}` is the name of the page the visitor is on, and `{url}` is its address |
| The words on the button | On a phone only the WhatsApp mark shows, and the words stay for screen readers |
| Corner and color | The words turn white or black, whichever is easier to read on your color |
| When you answer | The days and the hours, in the time zone of your site. `18:00` to `02:00` works too |
| Outside these hours | Show the button with a note that says when you open again, show it as usual, or hide it |

What you leave empty is written for you in the language of your site: English, Arabic, French, German, Spanish or Russian.

## Good to know

- The settings show the button as your visitors see it. Press it there to try it.
- If a cache keeps your pages for hours, the note about your hours can be as old as the cache.
- The theme has to call Bludit's `siteBodyEnd` hook, as the ones that come with Bludit do.

## Tests

Each change runs on real installations of Bludit 3.16, 3.22 and the coming 4, with PHP 7.4 to 8.5, and in a real browser. See [tests](https://github.com/arabybot/bludit-whatsapp-button/tree/main/tests).

## License

MIT. Made by [ArabyBot](https://arabybot.com/?lang=en), a business messaging platform from Cairo. WhatsApp is a trademark of Meta; this plugin is not made by Meta. The mark comes from [Simple Icons](https://simpleicons.org/).
