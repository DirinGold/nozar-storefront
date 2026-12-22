# AGENTS.md — rules for AI coding agents (Claude Code, Codex, …)

Project: **nozar-storefront** — WoodMart child theme for the Nozar gold-jewelry store.
The owner talks in **Persian**; reply in Persian, keep code identifiers and code comments in English.

## Project context (read before reviewing or changing anything)
[`docs/PROJECT-CONTEXT.md`](docs/PROJECT-CONTEXT.md) explains what this part does, what was done and when, the owner's decisions,
the contracts with the other Nozar repositories, what was and was not tested, and the known problems.
The real theme (0.15.2, same as the test site) is on branch `claude/nice-ramanujan-robye4`, not on `main`.

## Rules
1. Before writing or changing code, say what will change and wait for the owner's go-ahead.
2. Be honest and direct. Never claim something was tested unless you really ran it.
3. The hard rules in `README.md` apply: no pricing, try-on or assistant logic in the theme, and no change on the test site
   without approval. A push to the deployed branch can change the site.
4. Never commit WoodMart itself, secrets (API keys, tokens, `wp-config.php`, `.env`) or customer photos.
5. Correct features and store-to-shop coordination come first; security hardening and the tax system (مودیان) come last.
6. There is no automated suite here: run `php -l` and `node --check` on changed files, and say what was not tested.
