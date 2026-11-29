# Changelog

## [Unreleased]

Initial release.

- `#[Schedule]` attribute that lets editors plan when the nodes of a type go online and offline. A `#[Record]` has no publication and cannot carry it.
- Entries in the menu beside the editor's publish button, Plan publishing… and Plan taking offline…, each with a dialog for its time, worded by the state the plan meets: Online from, Publish changes on, or Offline from. Publishing takes the draft as it is at that time, so the same time plans an update of a node that is online. A line in the node's status names what the plans will do. Planning takes effect at once, apart from saving the node.
- Validation that refuses a time in the past, both times in the same minute and, for a node that is offline, a time to go offline without an earlier time to go online. A refused time keeps the dialog as the editor filled it in.
- Permission checks: planning needs the permission to change the node's type, and the overview lists only the plans of the types the user may change.
- Plans that run through Cosray's job queue on the queue `content-schedule`, as the user who planned them and with `{"source": "content-schedule", "planned": …}` as the cause of the events they write, which the node's history words as "planned". A plan with nothing to do is done and says so; one that cannot run fails with its reason and is not tried again.
- Plans that acting by hand supersedes: going online, or publishing the draft of a node that is online, drops the plan to go online; going offline drops the plan to go offline; deleting the node drops both.
- Schedule page in a Planning section of the content rail that lists upcoming plans by day and the plans that failed or ran in the last 30 days, filtered by action and type, words a plan to publish by the state it meets, and warns when plans are overdue because nothing runs the queue. `'content-schedule.nav' => false` turns the section off for a site that places the link itself.
- Dashboard card that counts the plans of the next seven days.
- `Plans` service that plans, cancels, lists and runs plans from code without permission checks.
- Migration for the `plans` table in the database namespace `content_schedule`, which `'content-schedule.prefix'` in `db.placeholders` changes.
- Translations for English, German, Spanish, French, Italian, Dutch, Polish and Portuguese.
