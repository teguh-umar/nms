---
date: 2026-12-07
tags: [nms, runbook, waf, upgrade]
status: active
---

# nms 1.2.1: upgrade from 1.2.0 (connection form behind a WAF)

Release 1.2.1 changes only the connection form. A web application firewall in front of GLPI blocked **Save**
on the form with the page "Web Page Blocked!" (suite WAF case 7). The form sent every tab in one request.
Now each tab is its own form, and the stored NMS URL is not sent back.

Paths assume GLPI in `/var/www/glpi`, run as `nginx`.

## 1. Upgrade from 1.2.0

Nothing on the VM needs to be set aside. Tables and settings stay as they are.

```bash
cd /var/www/glpi/plugins && sudo rm -rf /var/www/glpi/plugins/nms && sudo -u nginx unzip -q /tmp/nmsv1.2.1-rc1.zip && sudo -u nginx php /var/www/glpi/bin/console glpi:plugin:install nms --force && sudo -u nginx php /var/www/glpi/bin/console glpi:plugin:activate nms && sudo -u nginx php /var/www/glpi/bin/console glpi:cache:clear && sudo systemctl reload php-fpm && sudo -u nginx php /var/www/glpi/plugins/nms/tools/selfcheck.php
```

- [ ] Selfcheck ends with `ALL PASS`.
- [ ] **Log out and log in again.**
- [ ] The badges of every active connection are still green (Setup > NMS Integration).

## 2. The form

Manage connections > open a connection.

- [ ] Every tab except Webhook has its own **Save** button at the bottom of the tab. **Test connection** sits under the tabs.
- [ ] Connection tab, **URL**: the field is empty and the stored URL is shown above it ("Stored: ..."). Leave the field blank to keep it.
- [ ] **Test connection**: "Connection test OK".

## 3. Behind the WAF

Save each tab once **without changing anything**, one tab at a time. Each save must show "Connection saved", not
"Web Page Blocked!".

- [ ] Connection (Active stays ticked: a blank URL and blank secrets keep the stored values)
- [ ] Matching
- [ ] Tickets
- [ ] Alarm filter
- [ ] Write-back
- [ ] NMS hygiene

If a tab is still blocked: note the tab and the Support ID from the block page, and ask the WAF owner for the log
line (rule name and parameter name). Until it is fixed, change that tab's settings the way you did before 1.2.1.

## 4. Rollback

Unzip `nmsv1.2.0.zip` with the command of step 1. No table changed.
