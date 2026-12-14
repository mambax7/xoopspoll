XoopsPoll 2.1.0 RC1
===================
14 December 2026

Create single-choice or multiple-choice polls, control voting periods and display results on your site.

Requires PHP 8.2 or later and XOOPS 2.5.11 or later.
Use a database supported by your XOOPS installation.

Installation and updates
------------------------
1. Use a test site for this release candidate. Before an update, back up
   the database, module directory and uploads. Test restoring them together.
2. Extract the ZIP. Rename the folder containing xoops_version.php to
   xoopspoll and place it under the site's modules directory. Check that
   modules/xoopspoll/xoops_version.php exists without an extra directory.
3. In Administration, open System > Modules. Install XoopsPoll on a new site
   or update the existing module. Do not uninstall it to perform an update.
4. Review preferences and group permissions. Clear the caches through
   System > Maintenance and test with a non-administrator account.

Import sample data only on a disposable site. The import can replace
existing content and permissions. Skip it when testing an upgrade with
a populated database.

First poll
----------
Create a poll in administration. Enter the question and options, choose
single or multiple answers, and verify the start and end times in your
account's time zone. Choose whether guests may vote. Grant module access
to the intended groups and set block rights if the poll block is enabled.

Test a vote on the poll page. A cached form may send the visitor to a
confirmation page with the selection preserved. The vote counts once
after confirmation. Check the totals and the result shown to a visitor.

NewBB integration
-----------------
NewBB 5.1.0 supports XoopsPoll directly. Install and activate XoopsPoll
and select it in NewBB preferences. Do not overwrite NewBB files with
patches for older forum versions. Back up polls, choices and voting
records before an update and compare the totals afterwards.

See docs/changelog.txt for the release history.
https://github.com/mambax7/xoopspoll/issues
