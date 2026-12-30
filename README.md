# Automatio for Bludit

Research inside the Bludit admin. The plugin adds a page for administrators and editors where the [Automatio](https://automatio.ai) agent can:

- **Research a question**: it searches the web, opens pages and answers with the sources.
- **Write a draft**: an article about your topic. One click saves it as an unpublished draft in Bludit.
- **Check a text**: which statements do public sources confirm or contradict?
- **Read a page**: the text of one public page.

![The research page](docs/panel.png)

## Install

1. Download `automatio.zip` from the [latest release](https://github.com/automatio-co/bludit-plugin-automatio/releases/latest) and unpack it into `bl-plugins/`.
2. Activate "Automatio research" under Plugins.
3. Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys), switch on agent runs for it, give it a credit limit, and save it in the settings of the plugin. New accounts start with 1,000 free credits, without a card.

For Bludit 3.20 to 3.22 with the PHP extension curl. Tested with Bludit 3.22 on PHP 8.1 and 8.4.

## Good to know

- Each use spends credits of the key's owner. Prices are in the [API documentation](https://automatio.ai/api-docs).
- A task takes from ten seconds to several minutes. The browser asks for the result every few seconds, and you can leave the page and come back.
- The key stays on the server. It is checked before it is saved and is never shown again. The environment variable `AUTOMATIO_API_KEY` works too.
- What you type on the page is sent to automatio.ai, nothing else from your site. See the [privacy policy](https://automatio.ai/privacy).
- An AI writes the answers. Check the sources before you publish.

MIT licence. Questions: support@automatio.ai
