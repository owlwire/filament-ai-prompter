# Changelog

All notable changes to `filament-ai-prompter` will be documented in this file.

## Unreleased

- Initial release: AI assistant page, streaming answers, `@` mentions for Filament resources, resource scope, quick actions, any Prism provider.
- Conversation persisted in the session (per panel and tenant); "New chat" asks for confirmation, then shows an Undo notification for 8 seconds.
- Translations: es, fr, de, it, nl, pt_BR.
- Context names related records ("belongs to" relations such as an order's customer) when the user can view them, instead of only sending the foreign key.
- Line breaks in answers are kept; horizontal rules and quotes are styled.
- `AiPrompterPlugin::component()` lets extensions swap the Livewire component.
- New Owlwire one-line owl icon.
