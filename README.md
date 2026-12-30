# Magento 2 Email Log

Free Magento 2 module from M-Connect Media. It keeps a record of every email your store sends: who it went to, the subject, the template, the order it belongs to, and whether the mail server took it or refused it with an error.

- Product page: [mconnectmedia.com/magento-2-email-log.html](https://www.mconnectmedia.com/magento-2-email-log.html)
- Background and manual checks: [Magento order email not sent](https://www.mconnectmedia.com/blog/magento-order-email-not-sent/)

## The problem

A customer writes in: "I never got my order confirmation." Magento cannot tell you what happened. It keeps no list of sent emails. The order has an `email_sent` flag, but that only says the email was handed to the mail transport. If the mail server refused the message, the reason ends up in `var/log/exception.log` or `var/log/system.log` next to everything else, and someone with SSH access has to dig for it.

Two settings cause a lot of these tickets. "Disable Email Communications" set to Yes (often carried over from a staging database) stops all email without any warning. "Asynchronous sending" for sales emails waits for cron, so a stopped cron means no order emails.

## What this module does

- Records each email that goes through Magento's mail transport in the table `mconnect_email_log`: time, status, To, Cc, Bcc, From, subject, template ID, store, order ID and order number, and the error text when sending fails.
- Statuses: **Sent** (the mail server or sendmail accepted it), **Failed** (with the error, including the mail server reply when Magento passes it on), **Not sent: email disabled**.
- Shows the log under **System > Tools > Email Log**, newest first, 50 rows per page, with filters for status, recipient (starts with), order number and template ID. Each row has a view page.
- Adds an **Email Log** tab to the admin order view with the emails for that order.
- Shows an admin system message when Disable Email Communications is Yes at default scope or for any store view.
- **Message body (optional, off by default).** When you turn it on, the HTML or text body is stored and shown on the view page inside a sandboxed frame that cannot run scripts. The preview leaves out web fonts, which the sandbox would block. Bodies over 1 MB are skipped, and so are password reset, set-password, account confirmation and two-factor setup emails, because they carry one-time links. Stored bodies are cleared after 14 days.
- **Resend (optional, off by default).** For a message with a stored body, a Resend button opens a confirm page. After you confirm, the same subject and body go again to the original To addresses. The resend is logged as a new row linked to the original. Admin users need the "Resend Logged Emails" role resource.
- A daily cron job first clears bodies older than 14 days, then deletes rows older than 60 days, 1,000 rows at a time. It starts no new batch after 20 seconds, so a large backlog is cleared over several runs.

Logging problems are written to `var/log/email_log.log` and never stop an email. When the transport throws an error, the module records it and rethrows the same exception, so order placement and every other caller behave as before.

<!-- mcm-screenshots:start -->
## Video guide

[![Email Log for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Email Log for Magento 2: Every email the store sent](docs/email-log-grid.png)
*Every email the store sent* Search by recipient, order number or template to answer "did the email go out?" in seconds, with the time, subject, template and a SENT or FAILED status.

![Email Log for Magento 2: A failed email with the reason](docs/failed-email.png)
*A failed email with the reason* When sending fails, the row is marked FAILED and keeps the exact error, here a mail server that refused the connection, so you know what to fix.

![Email Log for Magento 2: The stored message and Resend](docs/order-email-body.png)
*The stored message and Resend* With body storage on, you can read exactly what the customer received. Resend sends the same message again after a confirm step and logs the new copy.

![Email Log for Magento 2: Email Log tab on the order](docs/order-view-tab.png)
*Email Log tab on the order* Each order page lists the emails sent for it: confirmation, invoice and shipment, with status and a link to each message.

![Email Log for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- It does not send, queue or retry mail by itself, and it does not change your mail transport or SMTP settings.
- "Sent" means the mail server accepted the message. The module cannot see whether it reached the inbox or went to spam.
- Emails Magento never builds are not in the log. When Disable Email Communications is Yes, Magento does not build order, invoice, shipment or credit memo emails at all, so there is nothing to log; the system message tells you instead. With asynchronous sending, order emails appear when the cron job sends them.
- Mail sent without Magento's mail transport (for example a direct PHP `mail()` call in custom code) is not logged.
- If another module sends mail in its own plugin on `TransportInterface::sendMessage()` that runs before ours and never calls the next plugin, those messages are not logged. Most SMTP modules call the next plugin; test yours on staging.
- Resend does not include Cc, Bcc or attachments, and uses the stored body as it was sent.
- Body capture is tested on 2.4.8 and 2.4.9. On 2.4.4 to 2.4.6 (Laminas mail) the module reads the first MIME part; we have not tested that on a live install.
- Nothing is sent to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Email Log. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Enabled | `mconnect_email_log/general/enabled` | `1` |
| Keep Log For (Days) | `mconnect_email_log/general/retention_days` | `60` |
| Store Message Body | `mconnect_email_log/body/enabled` | `0` |
| Keep Bodies For (Days) | `mconnect_email_log/body/retention_days` | `14` |
| Allow Resend From the Admin | `mconnect_email_log/resend/enabled` | `0` |
| Warn When Email Sending Is Disabled | `mconnect_email_log/notice/enabled` | `1` |

With Enabled set to No, nothing is recorded: the plugins read that one setting and pass every call straight on. The cleanup cron still runs, so old rows and bodies are removed on schedule.

Role resources: "Email Log" (System > Tools) to see the log and the order tab, "Resend Logged Emails" to resend, "M-Connect Email Log" for the settings.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9. The changes in 1.0.2: 2.4.8 only |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Backend`, `Magento_Config`, `Magento_Email`, `Magento_Sales`, `Magento_Store` |

Magento cron must run for the cleanup job.

## Install with Composer

```bash
composer config repositories.magento2-email-log vcs https://github.com/mcsventures/magento2-email-log
composer require mconnect/module-email-log:^1.0
bin/magento module:enable Mconnect_EmailLog
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/EmailLog`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module and its table:

```bash
bin/magento module:status Mconnect_EmailLog
mysql -e "SHOW CREATE TABLE mconnect_email_log\G" your_database
```

2. Send a test email. The quickest is the "Forgot your password?" link on the storefront sign-in page for a test customer, or place a test order.

3. Open **System > Tools > Email Log**, or query the table:

```bash
mysql -e "SELECT log_id, created_at, status, to_email, subject, template_id, order_increment_id, error_message FROM mconnect_email_log ORDER BY log_id DESC LIMIT 10" your_database
```

Status 1 is sent, 2 is failed, 3 is not sent because email is disabled. Times in the table are UTC; the admin shows your store time zone.

4. Open the test order in **Sales > Orders** and click the **Email Log** tab.

5. To see a failure on a staging copy, point **Stores > Configuration > Advanced > System > Mail Sending Settings** at an SMTP host that refuses the connection, send a password reset email and look for a Failed row with the error.

## Uninstall

```bash
bin/magento module:disable Mconnect_EmailLog
composer remove mconnect/module-email-log
bin/magento setup:upgrade
bin/magento cache:flush
```

If the `mconnect_email_log` table is still there afterwards and you do not need it, drop it with `DROP TABLE mconnect_email_log;`. It holds customer email addresses, so export it first only if you have a reason to keep it.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-email-log/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If order emails keep going missing, our [Magento support services](https://www.mconnectmedia.com/magento-support-services) team can trace the mail setup, cron and DNS records for you. A [Magento code audit](https://www.mconnectmedia.com/magento-code-audit) finds custom code that sends mail around Magento's transport. Need the log in your helpdesk or a different resend flow? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can build it. Or [contact us](https://www.mconnectmedia.com/contact).

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Cron Watchdog: [GitHub](https://github.com/mcsventures/magento2-cron-watchdog), [product page](https://www.mconnectmedia.com/magento-2-cron-watchdog.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Failed Payment Log: [GitHub](https://github.com/mcsventures/magento2-failed-payment-log), [product page](https://www.mconnectmedia.com/magento-2-failed-payment-log.html)
- Pending Order Cancel: [GitHub](https://github.com/mcsventures/magento2-pending-order-cancel), [product page](https://www.mconnectmedia.com/magento-2-pending-order-cancel.html)
- Log & DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner), [product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- CMS Revision History: [GitHub](https://github.com/mcsventures/magento2-cms-revision-history) | [Product page](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)

- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest) | [Product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)

- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard) | [Product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)

- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log) | [Product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
