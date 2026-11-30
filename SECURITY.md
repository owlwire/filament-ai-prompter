# Security policy

## Supported versions

Security fixes are released for the latest major version.

| Version | Supported |
| ------- | --------- |
| 1.x     | Yes       |

## Reporting a vulnerability

Please **do not open a public issue** for security problems.

Report it privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability**. Include the affected version, steps to reproduce and the impact you expect.

You will get a reply within a few working days. Once a fix is released, the advisory is published and you are credited, unless you prefer otherwise.

Issues that are in scope include, for example:

- a user reaching records through `@` mentions or the scope that their Filament policies or tenancy should hide;
- attributes listed in `$hidden` or `hidden_attributes` being sent to the AI provider;
- script injection through AI answers or record titles.
