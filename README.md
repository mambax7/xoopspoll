# XoopsPoll 2.1.0 RC1

Create single-choice or multiple-choice polls, control voting periods and display results on your site.

**Requires PHP 8.2 or later and XOOPS 2.5.11 or later.** This release candidate is intended for testing.

## Installation

Extract the source ZIP and rename the directory containing `xoops_version.php` to `xoopspoll`. Place it in `htdocs/modules/` and install or update **XoopsPoll** in System → Modules. Back up your database and uploads before updating. Import sample data only on a disposable site because it can replace existing data.

[Installation and configuration](docs/readme.txt) · [Release history](CHANGELOG.md) · [License](LICENSE)

## Changes in RC1

- Require confirmation on the poll page when a vote arrives without a valid form token. Count the vote once after confirmation.
- Correct single and multiple choice forms, anonymous voting and removal of votes and options.
- Use the administrator’s time zone when editing poll times.
- Set the minimum PHP version to 8.2.

## Testing

Tested on XOOPS 2.7.5 RC1 with PHP 8.2. The poll index and all ten voting regression checks passed. Separate testing on XOOPS 2.5.11.5 is pending.

[Report a security concern privately](https://github.com/mambax7/xoopspoll/security/advisories/new). Keep sensitive details out of public issues.

[Report a bug](https://github.com/mambax7/xoopspoll/issues) with your module, XOOPS, PHP and database versions, the affected user group, and steps to reproduce it.

[Module tutorial](https://github.com/XoopsDocs/xoopspoll-tutorial) · [Translations](https://github.com/XoopsLanguages) · [XOOPS](https://xoops.org/)
