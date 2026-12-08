Orphelins 0.7 - 2026.12.08
===========================================================
* [fix] The task of the plugin maintenance failed on its first run on a blog never checked
* [change] Link to the result on the page of the task of the plugin maintenance (#7)
* [docs] Where to find the result of the task of the plugin maintenance

Orphelins 0.6 - 2026.12.07
===========================================================
* [new] Report the media attached to entries which do not exist anymore or whose file is missing, with an action to detach them (#5)
* [new] Add a maintenance task to remove the links between entries and deleted media (#5)
* [docs] Explain the attached media and the links to deleted media
* [refactor] Apply Rector suggestions

Orphelins 0.5.1 - 2026.11.23
===========================================================
* [new] Family of the ClaudetteMcp tools, for the keys limited to some families

Orphelins 0.5 - 2026.11.22
===========================================================
* [new] Let other plugins tell the media they use, with the behavior OrphelinsUsedMedia (#4)
* [change] Look for unused media in the metadata of the entries too
* [docs] Media declared by other plugins are not unused

Orphelins 0.4 - 2026.11.19
===========================================================
* [fix] No link to the media page for an unused media without file, the core gives an error 500
* [new] Add filter of unused media by file, present or missing
* [docs] Explain how to delete all the missing media at once

Orphelins 0.3 - 2026.11.18
===========================================================
* [new] Add filter and sort by result, and CSV export of the lists

Orphelins 0.2 - 2026.11.18
===========================================================
* [fix] Delete the lines of a deleted media on databases without foreign keys

Orphelins 0.1.1 - 2026.11.15
===========================================================
* [lang] Do not override core translations

Orphelins 0.1 - 2026.11.14
===========================================================
* First release
* Add report of dead links, missing files and unused media of the blog, in two lists with filters and display options
* Add check of the entries by steps, with options: entries published since a date, domains not to check, days before a link is checked again
* Add actions on selected lines: check again, ignore, forget until the next check, delete unused media from the media library
* Add dashboard favorite giving the number of problems to fix
* Add task for the plugin maintenance, with its reminders
* Add tool list_content_problems for the plugin ClaudetteMcp
* Add user guide in French, with screenshots, and admin help in English and French

