# Changelog

All notable changes to `filament-ai-prompter` will be documented in this file.

## Unreleased

## v1.3.2 - 2026-12-18

- Answers are formatted while they stream in. Tables, lists and bold text no longer show as raw Markdown until the answer ends.
- A hint under the prompt box explains how to add data when "All data" is selected and nothing is mentioned, since no records are sent in that case. Extensions can override `shouldShowContextHint()`.

## v1.3.1 - 2026-12-08

- The package homepage is now https://owlwire.github.io, and the README describes AI Prompter Pro.
- CI actions are pinned to commit SHAs and kept up to date by Dependabot.
- Releases are now immutable: a published version's tag and files can't be changed.

## v1.3.0 - 2026-12-01

- Tool activity: while the model calls a tool, the answer shows "Using …", and the tools used are listed under the answer.
- `Assistant::onToolCall()` and `Assistant::getToolCalls()`; `AnswerGenerated` now carries `toolCalls`.
- `toolLabel()` and `describeToolCall()` hooks on `Prompter`, so extensions can name their tools.

## v1.2.1 - 2026-12-01

- Answers cut short by the length limit now show a notice, with how to get the rest.
- The default `max_tokens` is now 4096 (was 2048), so longer answers such as reports and tables aren't cut.
- `Assistant::wasTruncated()`.

## v1.2.0 - 2026-12-01

- `AnswerGenerated` and `AnswerFailed` events, with the tokens used by each answer, to log usage or costs.
- `Assistant::getUsage()` returns the tokens used by the last answer.
- Extension hooks on the `Prompter` component: `beforeSend()` (can refuse a prompt), `afterAnswer()` and `afterFailure()`.
- `excludeResources()` now adds to the excluded resources instead of replacing them.

## v1.1.0 - 2026-12-01

- `icon()` and `avatar()` replace the Owlwire owl with your own icon: an icon name from any Blade Icons set, an image URL or path, raw SVG, or a closure (for example a logo per tenant).

## v1.0.0 - 2026-11-30

First release.

- AI Assistant page with streaming answers and Markdown rendering, using any [Prism](https://prismphp.com) provider with your own API key.
- `@` mentions to attach records from your Filament resources, and a scope selector to focus on one resource.
- Records are read through each resource's query and policies; `$hidden` attributes and `hidden_attributes` are never sent. Related records ("belongs to") are named only when the user can view them.
- Quick actions: one-click prompts with an optional scope.
- The conversation survives page reloads (stored in the session, per panel and tenant). "New chat" asks for confirmation, then offers Undo for 8 seconds.
- Translations: en, es, fr, de, it, nl, pt_PT, pt_BR. The assistant replies in the user's language.
- Supports Filament 4 and 5 on PHP 8.2+.
- `AiPrompterPlugin::component()` and hooks on the `Prompter` component let packages extend it.
