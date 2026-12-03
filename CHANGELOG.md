# Changelog

## 1.0.1 - 2026-12-17
- Works on PHP 8.5: the message context no longer uses SplObjectStorage methods that PHP 8.5 deprecates (Magento turned the deprecation into an error and emails were not sent).

## 1.0.0 - 2026-12-17
- First release.
- Log every email that goes through Magento's mail transport in the `mconnect_email_log` table: time, status (sent, failed, not sent because email is disabled), To, Cc, Bcc, From, subject, template ID, store, order ID and order number, and the error text for failures.
- Optional message body storage (off by default), bodies over 1 MB are skipped.
- Admin page System > Tools > Email Log: newest first, 50 rows per page, filters for status, recipient, order number and template ID, and a view page per message with the body shown in a sandboxed frame.
- Resend from the admin (off by default): confirm page, form key, own role resource. Resends are logged as new rows linked to the original.
- "Email Log" tab on the admin order view.
- Admin system message when Disable Email Communications is Yes at default scope or for any store view.
- Daily cron job that deletes rows older than 60 days and clears bodies older than 14 days (both configurable), in batches with a time limit.
- Logging errors go to `var/log/email_log.log` and never stop an email from being sent. Transport errors are rethrown unchanged.
