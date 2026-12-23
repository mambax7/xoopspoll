# XoopsPoll 2.1.1

Create single-choice or multiple-choice polls, control voting periods and display results on your site.

**Requires PHP 8.2 or later and XOOPS 2.7.5 or later.**

## 2.1.1

On XOOPS 2.7.5 the Preferences page shows translated labels and descriptions for the admin editor, sample button and developer tools settings. Saved settings are kept when the module is updated.

## 2.1.0 Final

Polls validate choices and serialize voting and resets for each poll. A recount preserves question edits. On MyISAM, an interrupted vote or reset may require a recount or repair. Back up before administrative changes. Mixed-language labels stay next to their voting controls.

[Releases](https://github.com/mambax7/xoopspoll/releases)

## Installation

Extract the source ZIP and rename the directory containing `xoops_version.php` to `xoopspoll`. Place it in `htdocs/modules/` and install or update **XoopsPoll** in System → Modules. Back up your database and uploads before updating. Import sample data only on a disposable site because it can replace existing data.

[Installation and configuration](docs/readme.txt) · [Release history](CHANGELOG.md) · [License](LICENSE)

## Sample polls

On a disposable installation, enable the sample buttons in Preferences and open the XoopsPoll dashboard. ModuleTools 1.9.0 or later provides the data set selector. Select Harbor Photo Club in English or Arabic, click Import and confirm. Each set has two open and two closed polls relative to the import date, with anonymous example votes. Classic English keeps the original fixed dates. Import and Clear replace existing records. Back up first, especially on MyISAM tables where rollback is unavailable.

## Changes in RC1

- Require confirmation on the poll page when a vote arrives without a valid form token. Count the vote once after confirmation.
- Correct single and multiple choice forms, anonymous voting and removal of votes and options.
- Use the administrator’s time zone when editing poll times.
- Set the minimum PHP version to 8.2.

## Testing

Run `php -d zend.assertions=1 tests/check-club.php` and `php -d zend.assertions=1 tests/check-forms.php` from the installed module. For the ballot test, require `tests/check-ballots.php` in a CLI process and call `checkBallots($connection, $htdocs)` with a mysqli connection to an empty disposable MariaDB database and the path to the XOOPS web root.

[Report a security concern privately](https://github.com/mambax7/xoopspoll/security/advisories/new). Keep sensitive details out of public issues.

[Report a bug](https://github.com/mambax7/xoopspoll/issues) with your module, XOOPS, PHP and database versions, the affected user group, and steps to reproduce it.

[Module tutorial](https://github.com/XoopsDocs/xoopspoll-tutorial) · [Translations](https://github.com/XoopsLanguages) · [XOOPS](https://xoops.org/)
