# Changelog

## 1.2.2 (nms)

- Final release of the layout changes. Same code as 1.2.2-rc2, which passed on staging (GLPI 11.0.13, fake data): upgrade test from 1.2.1 with a page crawl (no broken page, no new PHP error), an HTTP check of the wrench, the connection list links and the entity names, and the 1.2.1 connection form test again. Only the version changes. No database change.

## 1.2.2-rc2 (nms)

- Connection list: a connection without a name is listed as "No name (id)", so it can still be opened now that the Edit column is gone. Found on staging with 1.2.2-rc1.

## 1.2.2-rc1 (nms)

- Setup > Plugins now shows the wrench (configure) icon for NMS Integration, as for the other suite plugins. It opens front/config.php: users with core config read rights land on the shared settings page (Setup > ICT Tools, nms section), and NMS admins without them get the standalone settings page.
- Connection list: the connection name opens its form, as in the other suite plugins; the separate Edit column is gone. The Entity column shows the entity name, with "(and children)" when the connection is recursive, instead of the entity id.

## 1.2.1 (nms)

- Final release of the connection form fix (WAF case 7). Same code as 1.2.1-rc1, which passed on staging (GLPI 11.0.13, fake data): upgrade test from 1.2.0 with a page crawl before and after (no broken page, no new PHP error), and a form test over HTTP. In that test each tab saved unchanged posts no URL and changes nothing, a change on one tab changes only that setting, URL blank keeps it and "Remove" clears it, and Test connection and Generate new token still work. Only the version changes. Staging has no WAF: the per-tab saves behind the production WAF are checked with runbook 1.2.1.

## 1.2.1-rc1 (nms)

- Fix (WAF case 7): a web application firewall in front of GLPI blocked **Save** on the connection form (Attack ID 20000008), so a connection could not be activated from the form. The form sent every tab at once, with the stored NMS URL, the ticket patterns and the hygiene lists. Now:
  - every tab of the connection form is its own form with its own **Save**: a save sends that tab's fields only, and the other tabs keep their stored values. The connection row (name, URL, entity, Active, Tickets, Write-back) changes only from the **Connection** tab;
  - the stored NMS URL is shown as text, not as the field's value: leave the field blank to keep it, type a new URL to change it, or tick "Remove the stored value". A save that does not change the URL sends no URL;
  - **Test connection** and **Generate new token** have their own small forms and send the connection id only;
  - a new connection is created from the Connection tab; its other tabs are edited once it exists.
- Not verified behind the production WAF: the WAF log has not yet named the parameter that triggered the block. Runbook 1.2.1 says what to check.

## 1.2.0 (nms)

- Final release of the PRTG driver. Same code as 1.2.0-rc1, which passed the synthetic staging test (install from the zip; a PRTG connection against the offline mock with the classic API, then switched to API v2: Test connection, device and alarm sync, no tickets, no write calls on v2, cleanup and full restore check). Only the version changes. Not verified against a live PRTG (user decision 2026-11-22): treat the first sync of a real subsidiary connection as a test, as the runbook says.
- Note: while the opmanager plugin is installed, its automatic actions are also named DeviceSync and AlarmSync. In Setup > Automatic actions, run the rows of the NMS Integration plugin.

## 1.2.0-rc1 (nms)

- **Not verified against a live PRTG.** The PRTG driver was built from Paessler's documented API with synthetic fixtures for PRTG 26.4, 26.3 and 26.2, and an offline mock endpoint (`tests/mock_prtg/`). The 26.3 and 26.2 build numbers and the timezone of the classic `lastcheck_raw` field (assumed UTC) are unverified.
- **PRTG driver**: polls devices and sensors (alarms); filters by group and alarm states. The GLPI admin picks the API per connection: classic (default), or API v2, which is experimental and read-only (from PRTG 24.3; the Application Server must be enabled before PRTG 26.4).
- **Write-back is acknowledge only, on Down sensors.**
- **Outbox**: it now drops actions a brand cannot do and fails unsupported ones without retry (OpManager and Zabbix unchanged).
- Deferred: v2 write-back, webhook, serial, MAC and FQDN matching, entity isolation of views. Do not give nms rights to subsidiary users yet.

## 1.1.0 (nms)

- Final release of the Zabbix driver and per-connection Coverage. Same code as 1.1.0-rc2, which passed the synthetic staging test (install from the zip, a Zabbix connection against the offline mock: Test connection, device and alarm sync, no tickets, cleanup and full restore check). Only the version changes. Not verified against a live Zabbix (user decision 2026-11-22): treat the first sync of a real subsidiary connection as a test, as the runbook says.

## 1.1.0-rc2 (nms)

- Zabbix login mode sends no empty credentials (a missing username or password is reported instead) and makes at most one login attempt per sync run, so a wrong password cannot lock the Zabbix account.
- Runbook section 1 points to the section 2 pre-check.
- Plugin author shown in GLPI: Teguh DHAMAR.

## 1.1.0-rc1 (nms)

- **Not yet verified against a live Zabbix.** The Zabbix driver was built against the documented API shapes of Zabbix 6.0 LTS to 7.4 (the newest line checked at build time; a newer line, e.g. 8.0, is verified before it is supported), and tested only with synthetic fixtures (6.0.40, 7.0.20, 7.4.5) and an offline mock endpoint (`tests/mock_zabbix/`).
- **Zabbix driver**: covers Zabbix 6.0 LTS to 7.4. Polls hosts (devices) and problems (alarms); filters by host groups, minimum severity and suppressed problems; detects the API version and the auth style (API token, or user and password); optional write-back of note, acknowledge and close.
- **Entity-scoped matching**: a connection with an entity matches only inside that entity (root entity with recursion is unchanged, so OpManager behaves as before).
- **Coverage per connection**: a connection column and filter, a per-connection Coverage %, the "Expected from" source and per-connection counts; `front/coverage.php?connection=<id>` (CSV export too).
- **Neutral labels**: the asset tab, lists, crons and Coverage no longer carry one brand's name.
- **New Zabbix connection defaults**: ticket prefix `[ZBX-...]`, Plugin rules as source, the connection's entity, hygiene "Disabled".
- Deferred: serial, MAC and FQDN matching; webhook; entity isolation of views. Do not give nms rights to subsidiary users yet.

## 1.0.0 (nms)

- First final release. Same code as 1.0.0-rc6, which passed the full synthetic test on staging (install, copy from opmanager, cutover of dashboard widgets, Coverage, restore). Only the version changes.

## 1.0.0-rc6 (nms)

- Fix: the Coverage page and the Coverage dashboard cards always showed 0. They read devices, alarms and tickets of connection 0, which never exists. They now count every **active** connection, and nothing while none is active.
- Shared suite library updated to the canonical copies: `ConfigTab` r5 (`46feaa6c`) with its entry point `front/pgnsuite.settings.php` (`4bff4a4b`), and `Menu` (`34f40cbb`). The suite settings now have their own Setup entry, **ICT Tools**, instead of a tab on Setup > General. Selfcheck and the release check pin the new hashes.
- Runbook: log out and in again after installing or (de)activating a plugin. GLPI keeps the menu in the browser session, so the breadcrumb could still read "OpManager devices" until a new login.

## 1.0.0-rc5 (nms)

- **Core references carried over**, the way GLPI 11 moved GenericObject types to Asset definitions. The copy from opmanager now also carries the GLPI rows that name opmanager's lists and cards, so nothing breaks when opmanager goes:
  - column choices, saved searches and default searches of the opmanager Device and Alarm lists are copied to the nms lists, with opmanager's search option numbers (1-13) mapped to nms's (8380-8392) field by field. opmanager's own rows stay;
  - dashboard widgets with an OpManager card are switched in place to the same NMS Integration card (position, size and colour kept), only once opmanager is no longer active. Before that, the copy reports them as `dashboard_cards_waiting`. Runbook steps 2, 5b, 6 and 9 say what to check.
- The Device and Alarm lists are named **NMS devices** and **NMS alarms**. They were still "OpManager devices/alarms", so the sidebar showed them twice next to the opmanager plugin.

## 1.0.0-rc4 (nms)

- Fix: opening a connection (Edit or Add connection) failed with `Using $this when not in object context` in `DbOutboxStore::summary()`, a `static fn` that read `$this`. A new test fails on `$this` inside any static closure in the shipped code.
- The Profiles tab is now named **NMS Integration**. It was still "OpManager", so a profile showed two OpManager tabs while the opmanager plugin is installed. The dashboard card group is renamed the same way.

## 1.0.0-rc3 (nms)

- Fix: the install failed on MySQL with error 1292 (`Incorrect datetime value: '' for column 'last_device_sync'`). The copy from opmanager rewrote the whole connection row to store its settings, and sent `''` into the empty sync dates. It now writes only the settings column. `DbConnectionStore::save()` also turns `''` into NULL for the connection's date columns. The migration test's fake database now rejects `''` in any TIMESTAMP column, as MySQL strict does.
- A retry after the failed rc2 install is safe: the copy finds the connection it already created and fills in the rest.

## 1.0.0-rc2 (nms)

- Fix: the install failed on MySQL with error 1101 (`BLOB, TEXT, GEOMETRY or JSON column 'password' can't have a default value`). The `password`, `webhook_token`, `settings` and `last_error` columns of `glpi_plugin_nms_connections` are now `TEXT NULL` / `LONGTEXT NULL`. The schema test rejects a DEFAULT on any TEXT, BLOB or JSON column.
- Runbook step 1 removes an old `plugins/nms` folder before unzipping, so a retry after a failed install works.

## 1.0.0-rc1 (nms)

First release candidate of **NMS Integration** (`nms`), the multi-NMS successor of opmanager. It starts from opmanager 1.3.2 and behaves the same for OpManager. Install and cutover: `docs/runbook-1.0.0.md`.

- **Connections.** Each NMS is a connection with its own URL, API key, webhook token, entity, and switches for Active, Tickets and Write-back. Each connection has its own matching, ticket, alarm filter, write-back and hygiene settings. The global Setup keeps only the asset types and the stale limit, plus one row of status badges per active connection. Release 1.0.0 drives OpManager only.
- **Migration from opmanager.** Install creates the disabled connection **OpManager (migrated)** and copies opmanager's config, devices, alarms with their tickets, outbox, storms, ticket requests, hygiene exceptions, hygiene tickets and profile rights. The copy is idempotent. Run it again from Setup ("Copy from opmanager again") or with `tools/migrate_from_opmanager.php`.
- **Webhook** at `/plugins/nms/front/webhook.php`. The token in `X-NMS-Token` (or `X-OPM-Token`) picks the connection. A missing or unknown token gets HTTP 403.
- **Write-back** (notes, acknowledges, clears) goes to the connection the ticket's alarm came from, under that connection's service user and lock.
- **Status per connection.** A failed sync shows its error on the connection and no longer counts as a fresh sync.
- A connection without tickets (the default for a new one) syncs alarms for the asset tab and needs no service user.
- opmanager stays untouched. Its own locks, hooks and paths are no longer shared: `nms_alarm_sync`, the `nms_liveness` hook, ticket external ids `nms:<connection>:…`.

## 1.3.2

Same as 1.3.2-rc1, which passed the production check on 2026-11-10 (the Manual page shows "Manual for version 1.3.1" with no lag warning).

## 1.3.2-rc1

- Docs only, no code change: `docs/manual.md` is Copilot's 1.3.1 revision of the manual. It documents 1.3.1, and its labels now match the screens ("Exclude from hygiene tickets", "Monitored and in GLPI").

## 1.3.1

Same as 1.3.1-rc1, which passed the production check on 2026-11-10 (the Manual page shows "Manual for version 1.3.0" with no lag warning).

## 1.3.1-rc1

- Docs only, no code change: the user manual (Copilot, suite `docs/manual/opmanager.md`, documents 1.3.0) now ships as `docs/manual.md`. The **Manual** page shows it instead of the "not installed" notice.

## 1.3.0

Same code as 1.3.0-rc7, which passed the production check on 2026-11-10. The rc sections below list the details.

- **NMS hygiene (D34).** Every OpManager device gets a hygiene condition, from its monitoring state plus liveness evidence. The evidence comes from the GLPI agent, Mist and a TCP probe inside the listed segments. Other plugins can add evidence sources through the `opmanager_liveness` hook. The plugin never changes anything in OpManager.
- **Weekly Request tickets.** These tickets skip the ticket business rules, and each list is split into Server/VM/storage, Network and Unknown category.
  - **"Monitored in OpManager, not in GLPI":** assigned to the asset technician(s). The GLPI and asset team groups and the NMS team group are observers.
  - **"Unmanaged in OpManager: remove or check":** assigned to the NMS team group.
  - Later runs add followups to the open tickets.
- **Per-device exceptions** with a reason and a history. They need the new right **NMS hygiene**.
- **Manual page**, linked from the sub-navigation and from Setup. It shows `docs/manual.md` once that file ships.
- **Fixes:** the Profile rights matrix now has one label per right, and the SelfCheck lib SHAs match the shipped files.

## 1.3.0-rc7

- Change (user decision 2026-11-09, option A): the "not in GLPI" ticket has no assigned group. On production the Escalade plugin ("Remove old assign group on new group assign") keeps only the last assigned group, so of SysAdmin, ITOC and SOC L1 only SOC L1 remained. The asset technician(s) now own the ticket. The GLPI and asset team groups become **observers**, with the NMS team group.
- Turning hygiene tickets on now needs at least one **Asset technician** and the NMS team group. The GLPI and asset team groups are optional.
- SelfCheck `hygiene/groups` also checks that the asset technicians exist.

## 1.3.0-rc6

- Fix: on the "not in GLPI" ticket, the Behaviors plugin ("Use the technician's group" = First, on ticket creation) replaced the GLPI and asset team groups with the asset technician's first group. The ticket is now created with the groups only, and the asset technician(s) are added just after, as ticket actors. Behaviors' update setting does not touch them.

## 1.3.0-rc5

- Fix: the hygiene tickets were rewritten by the alarm business rules. A rule such as "Description contains 10.20.10." → Assign group SysAdmin matched the device list, so the NMS ticket went to SysAdmin and ITOC was dropped from the other ticket. Hygiene tickets are now created with GLPI's `_skip_rules` flag, so the groups and technicians are exactly those set in Setup.
- New Setup field **ITIL category of the hygiene tickets** (config key `hygiene_itil_category`, optional), since business rules no longer set one.
- Fix (Manual page): the version parser now reads Copilot's bold header ("Versi didokumentasikan: **1.3.0**"), and the lag warning compares major.minor only, so a 1.3.0 manual does not warn on 1.3.1.

## 1.3.0-rc4

- The hygiene "not in GLPI" ticket is split by domain too (Server, VM and storage / Network / Unknown category), like the NMS ticket.
- New Setup field **Asset technician(s)** (config key `hygiene_glpi_users`, optional). Each chosen user is assigned to the "not in GLPI" ticket next to the GLPI and asset team groups.
- New **Manual** page (suite rule 2026-11-09). It is linked from the OpManager sub-navigation and from Setup. It shows `docs/manual.md`, rendered safely with GLPI's league/commonmark: raw HTML is escaped and unsafe links are dropped. When the file is missing, the page shows a notice; when the manual documents an older version, it shows a warning. Before a build, copy `<suite>/docs/manual/opmanager.md` to `docs/manual.md` and commit it; it is the only docs file that ships in the zip.

## 1.3.0-rc3

- The NMS hygiene ticket stays one ticket for the shared NMS team. Each section (dead / liveness unknown) is now split into **Server, VM and storage**, **Network** and **Unknown category**, so the server team and the network team each find their part. The domain comes from the OpManager category; when that is unknown, from the paired GLPI asset type (Computer or NetworkEquipment).

## 1.3.0-rc2

- Fix: in the Profile rights matrix, the new hygiene right showed as a second "Monitoring" row. It is now labelled **NMS hygiene**.
- Fix: SelfCheck `suite/lib-shas` failed on the VM since 1.2.0. It still expected ConfigTab r3 and AssetTab r1. It now checks the shipped ConfigTab r4, AssetTab r2 and Menu r1.

## 1.3.0-rc1

- New **NMS hygiene** (D34). GLPI is the asset source of truth; OpManager only monitors.
  - Every device gets a hygiene condition:
    - monitored but not in GLPI;
    - monitored, needs manual pairing;
    - unmanaged and dead;
    - unmanaged with unknown liveness;
    - unmanaged but still alive;
    - fine;
    - excluded.
  - Weekly Request tickets, one per team:
    - **not in GLPI:** assigned to the GLPI and asset team groups, with the NMS team as observer;
    - **unmanaged, dead or unknown:** assigned to the NMS team, who remove the device from OpManager.
  - While a ticket is open, later runs add a followup with only the changes. A new ticket is created
    only after the previous one is solved, closed or deleted.
  - Unmanaged devices proven alive get no ticket, because they are taken to be unmanaged on purpose (licence limit).
  - Liveness comes from the GLPI agent's last contact, the Juniper Mist plugin, and a TCP probe
    limited to the segments you list. Other plugins (e.g. a future FortiCloud plugin) can add
    sources through the `opmanager_liveness` hook.
  - Each device can be excluded from these tickets, with a required reason. Who and when is kept,
    and the exclusion can be cancelled. Needs the new right **OpManager hygiene** (Update).
  - The plugin never deletes or changes anything in OpManager.
- New Setup tab **NMS hygiene**, a status badge, and Devices list columns and filters:
  hygiene condition, liveness, evidence, liveness checked.
- **Hygiene tickets are off after the upgrade.** Review the classification for a week, then
  turn them on (see `docs/runbook-v1.3.0.md`).
- New daily cron task `HygieneCheck` (CLI).

## 1.2.0

- OpManager moved into the shared sidebar menu **ICT Tools** (one menu for all suite plugins,
  one entry per plugin). The own top-level "OpManager" menu is gone. Devices, Alarms and
  Coverage are now tabs at the top of each OpManager page.
- The menu label can be changed in Setup > General > suite tab > General (default "ICT Tools").
- Plugin author is now "ICT".
- Ships the shared suite files Menu r1, ConfigTab r4 and AssetTab r2.
- Log in again after the upgrade: GLPI keeps the menu in the session.
- While other suite plugins are not yet upgraded, they keep their own menus, and the Setup tab
  may still be called "ICT Tools" (the first plugin loaded supplies the tab).

## 1.1.0

- New Setup option **Ticket source** (tab Tickets), default **OpManager webhook criteria** (D32):
  - only alarms that the OpManager "Invoke a Webhook" profile sends get a ticket, if their
    IP is in a production range; the severities and the alarm filter are not used;
  - a Solved ticket is reopened, and a ticket in the trash is restored, only when the
    webhook sends that alarm again; the poll alone never creates, reopens or restores;
  - the poll still stores every alarm and keeps followups, Clear and Solve of existing tickets;
  - a webhook answered 202 (sync busy, API down) is remembered and handled by the next poll.
- A webhook alarm whose ticket could not be created (error, or a template mandatory field missing) is retried by the next poll until it succeeds.
- Do not enable repeat notifications on the OpManager webhook profile: every repeat counts as a new webhook and reopens a Solved ticket.
- Known limitation: a ticket that a technician trashes while it is linked as a child (Linked tickets) of another ticket is treated like a merged ticket; its alarm moves to the parent.
- **Plugin rules** keeps the 1.0.2 behaviour.
- An alarm whose ticket was merged now follows the ticket it was merged into.
- Setup: the Webhook badge is red when the webhook mode has no token (no ticket would be created).
- Upgrade adds the table `glpi_plugin_opmanager_ticketrequests`. Check in OpManager that the
  webhook profile has the criteria you want (e.g. Device Down, Critical) and "Notify when the
  alarm is cleared".
## 1.0.2

- Fix (D31): a flapping alarm (for example a CPU threshold going Clear / Critical every
  poll) no longer adds a followup to a **Solved** ticket on every Clear. A Solved ticket
  gets no further "is Clear" followups.
- Stricter followups on open tickets: one alarm adds at most **one followup per hour**,
  whatever changed (severity, message, active again, Clear). Before, only message changes
  were limited; severity changes and Clear / active-again were posted every time.
- A Clear that is held back by this limit still solves the ticket when all its alarms are Clear.

## 1.0.1

- Fix (D30): a **Closed** ticket is no longer reopened, or followed up, when its OpManager
  alarm comes back with the same alarm ID. Before, a flapping CPU threshold alarm reopened
  closed tickets again and again.
- A recurrence after Close is now treated as a **new alarm**: severity, production ranges
  and the alarm filter apply. If it passes, it gets a new ticket linked to the closed one.
  If it does not pass (for example CPU, when the filter is "Only: Device Down"), it is only
  recorded.
- A **Solved** ticket is reopened only if its alarm still passes the alarm filter.
- Tip: to have GLPI close solved tickets at once, set the entity's *Automatic closing of
  solved tickets after* to *Immediately*.

## 1.0.0

First major release. It contains no new features; it is the production-verified state of 0.6.0
on VM-SERVER-03 (user, 2026-10-02):
- OpManager device sync and matching to GLPI assets, with a Monitoring section on the assets;
- tickets from Critical alarms on production IP ranges, with an alarm filter;
- an OpManager webhook receiver;
- GLPI → OpManager: notes, acknowledge and clear for actions typed by technicians;
- the Coverage page and native dashboard cards;
- the Setup page as a status strip plus tabs.

A `/code-review low` pass over the whole history (`d4b7871..0.6.0`) reported no findings.

## 0.6.0

- **Coverage page** (OpManager → Coverage) compares OpManager devices with GLPI assets:
  - KPI cards: coverage %, GLPI assets in scope, OpManager devices, Not in GLPI, Not monitored, Ambiguous;
  - five follow-up lists: Not in GLPI, Not monitored, Ambiguous, Name differs, Stale;
  - each list is paged, has links to the asset or device, and exports to CSV (Excel-ready);
  - filters: production IP ranges only, and category.
- **Native GLPI dashboard cards** (group "OpManager" under *Add widget*):
  - coverage %, devices, not monitored and not in GLPI as big numbers;
  - matching as a pie, devices by category as stacked bars, active alarms by severity, open alarm tickets;
  - every card checks the monitoring right; figures are cached for 5 minutes per entity set.
- **Setup redesigned:** a status strip (API key, device sync, alarm sync, webhook, queue to
  OpManager), then tabs (Connection, Matching, Tickets, Alarm filter, Webhook, To OpManager).
  The last tab used is remembered. All existing settings are unchanged.
- New setting (Matching tab): the GLPI statuses counted as "in use" by the Coverage page and
  the cards (empty = all).

## 0.5.0

- A public followup by a GLPI technician now also **acknowledges** each still-active alarm of
  the ticket in OpManager, after the note (D27). This shows in OpManager that someone is on
  it. Repeating an acknowledge is harmless, and no second one is queued while one is waiting.
- The same rules apply as for notes: human actions only; private followups, merged copies and
  the plugin's own followups are never sent.

## 0.4.1

- Webhook: `alarm_id` and `entity` accept any printable text up to 255 characters. Before, the
  limit was letters, digits and `._:-` up to 64, which can refuse real interface entities
  that contain `/`, spaces, or are longer.
- Webhook: OpManager "Test Action" sends `$alarmid`/`$entity` unfilled. The plugin now answers
  200 "test received" instead of 400, so the test passes, and no alarm is processed.
- Webhook: every answer is logged, including successful ones (`Webhook: HTTP 200 processed: ...`).
  A refused body is logged in part, so the log shows what OpManager actually sent.

## 0.4.0

- GLPI → OpManager:
  - when a GLPI user adds a public followup to an alarm ticket, each still-active alarm of
    the ticket gets a note;
  - when a GLPI user solves or closes the ticket, each still-active alarm gets a note and is
    then cleared in OpManager;
  - actions made by the plugin itself, by cron or by GLPI automation are never sent back.
- Queue with retries (1, 2, 4 … 60 min; the Setup limit defaults to 10). Setup shows the queue
  status and the last error.
- Alarm page: the title shows the device and the alarm ID (it was "N/A"), and the OpManager
  entity is shown.

## 0.3.0

- OpManager webhook receiver `/plugins/opmanager/front/webhook.php`:
  - OpManager "Invoke a Webhook" POSTs `{"alarm_id":"$alarmid","entity":"$entity"}` with header
    `X-OPM-Token`; the alarm is fetched from the API and processed by the same engine as
    AlarmSync, so tickets appear and are solved within seconds;
  - the 10-minute poll stays as the safety net.
- The token is generated in Setup, stored encrypted, and shown once.
- Cron and webhook share a MySQL lock, so one alarm is never ticketed twice.
- Alarm filter for new tickets (Setup > Tickets from alarms): tick OpManager event types
  and/or list message keywords; mode Exclude (e.g. no ticket for CPU Utilization) or Only.
  Filtered alarms are still stored and shown; alarms that already have a ticket are unaffected.
- The webhook creates tickets with the same rights and entities as the cron, re-reads the
  alarm only after taking the lock, shows a new token once in the Setup form, and logs
  every non-200 answer.
- Fix: ticket patterns saved from the Setup textarea (CRLF) are normalised, and the
  0.2.1 description upgrade now also recognises them.

## 0.2.2

- Fix: alarm and device sync failed with "Undefined constant
  GuzzleHttp\ClientInterface::MAJOR_VERSION" when another plugin (telegrambot) ships its own
  Guzzle 6. The OpManager client now uses ext-curl directly.

## 0.2.1

- The default ticket description now carries `Category: {category}` (OpManager's device
  category: Server, Switch, Firewall, Storage, Wireless, ...), so GLPI's own
  **Business rules for tickets** can map it to an ITIL category. A category is needed
  before a ticket can be Solved/Closed when the Behaviors plugin requires one.
- Upgrade: an installation still using the 0.2.0 default description is moved to the new
  one; a customised description is left untouched (add `Category: {category}` yourself).

## 0.2.0

- Alarm polling: CLI cron `AlarmSync` (every 10 min) pulls OpManager's active alarms
  (`alertType=ActiveAlarms`) into `glpi_plugin_opmanager_alarms`.
- Tickets from alarms:
  - one ticket per OpManager alarm id;
  - alarms of the same device join its open ticket;
  - the same alarm id back after a clear reopens its ticket;
  - Solved only when every alarm on the ticket is confirmed Clear by OpManager;
  - a repeat of the same device + alarm type within 24 h is linked to the earlier ticket;
  - alarm storm brake (10 new tickets / 5 min → one storm ticket).
- Tickets only for the ticketed severities (default Critical) **on production assets**: the alarm IP
  or an IP of the matched GLPI asset lies in an IP Addressing range selected in Setup.
- Ticket content through a GLPI ticket template, and title/description patterns in Setup
  (variables include `{category}`).
- Ticket entity: asset entity → GLPI IP network entity → default.
- API key now sent only in the `apiKey` header.
- Monitoring section lists the asset's OpManager alarms; new "OpManager alarms" list page.

## 0.1.1

- OpManager error responses (HTTP 200 with `{"error":{"code","message"}}`, e.g. a rejected
  API key) are now shown as `OpManager error <code>: <message>` in Setup and in
  `files/_log/opmanager.log`, instead of "device list has an unexpected shape".
- Verified on production 2026-09-30: with a valid key the device list parses as assumed
  (933 devices synced).

## 0.1.0

- First release: OpManager device sync (CLI cron `DeviceSync`, hourly) with matching to
  existing GLPI assets (Computer, NetworkEquipment, custom assets). Five match modes;
  manual pins always win; a name or IP owned by more than one asset goes to "Needs review".
- OpManager sidebar sector with the device list and manual pin/unpin.
- "Monitoring" section in the shared ICT Tools asset tab.
- Setup in Setup > General > ICT Tools > OpManager; API key encrypted at rest.
- Alarms and tickets are NOT in this release (Plan 2).
