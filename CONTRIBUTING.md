# Contributing

Thanks for helping improve Filament AI Prompter. Bug reports, translations and pull requests are all welcome.

## Before you start

- For a bug, open an issue with steps to reproduce first, unless the fix is small and obvious.
- For a new feature, open an issue to discuss it before writing the code, so your time isn't wasted on something that doesn't fit the package.
- Report security problems privately, as described in [SECURITY.md](SECURITY.md).

## Setup

```bash
git clone https://github.com/owlwire/filament-ai-prompter.git
cd filament-ai-prompter
composer install
```

## Checks

Every pull request must pass the same checks as CI:

```bash
composer test      # Pest
composer analyse   # PHPStan (Larastan)
composer format    # Laravel Pint
```

CI runs the tests on PHP 8.3 to 8.5 against Filament 4 and 5. Keep both versions working: Filament 4 uses Livewire 3 and Filament 5 uses Livewire 4.

## Pull requests

- One change per pull request, with a test that fails without it.
- Update `README.md` when behaviour or configuration changes, and add a line to `CHANGELOG.md` under "Unreleased".
- Never send data to the AI provider that the user couldn't see in the panel. New context must go through the resource's query and policies.

## Translations

Translations live in `resources/lang/{locale}/prompter.php`. To add a language, copy the `en` file, translate the values and keep the keys unchanged.
