# Deploy to Laravel Cloud

## Prerequisites

- A [Laravel Cloud](https://cloud.laravel.com) account (free tier is enough)
- PHP 8.4 or newer: set the environment's PHP version to **8.5** (or at least 8.4) in the Laravel Cloud settings *before* deploying. `composer.json` requires `^8.4` and the dependencies in `composer.lock` need PHP >= 8.4.1, so an older PHP makes the app fail at boot with a Composer platform error.
- The repository on GitHub

## Steps

1. **Create a new project** on Laravel Cloud and connect the GitHub repository
2. **Set the environment variables** in the Laravel Cloud control panel:

    | Variable                | Value                                    | Notes                                                    |
    | :------------------------ | :----------------------------------------- | :---------------------------------------------------------- |
    | `APP_ENV`               | `production`                             |                                                            |
    | `APP_DEBUG`             | `false`                                  |                                                            |
    | `APP_URL`               | `https://your-domain.laravel.cloud`      |                                                            |
    | `DB_CONNECTION`         | `mysql`                                  | Laravel Cloud provides MySQL                               |
    | `APP_LOCALE`            | `it`                                     |                                                            |
    | `SESSION_SECURE_COOKIE` | `true`                                   | Defaults to `true` automatically when `APP_ENV=production`, but set it explicitly if you're unsure — it's what makes the session cookie `Secure` over HTTPS |
    | `MAIL_FROM_ADDRESS`     | your noreply address                     | The sender address for transactional emails                |
    | `MAIL_FROM_NAME`        | `${APP_NAME}` or similar                 | The sender's **display name** — set this explicitly if the same noreply mailbox is shared across several apps on your domain, so recipients can tell them apart; defaults to `APP_NAME` if unset |
    | `PRIVACY_CONTACT_EMAIL` | a real, monitored mailbox                | Shown on the `/privacy` page for data-subject requests. **Must not be the noreply address above** — it needs to be read by someone |
    | `MAIL_MAILER`           | `log`                                    | For testing, then switch to `resend` once you have a [Resend](https://resend.com) account (free tier, see below) — set `RESEND_KEY` too. Laravel Cloud's own Resend integration is currently API-only (no dashboard UI as of 2026-10), so use a Resend account directly instead of waiting for it. |
    | `RESEND_KEY`            | your Resend API key                      | Only needed once `MAIL_MAILER=resend`                     |

    **Setting up Resend** (2026-11-28): sign up at [resend.com](https://resend.com), no card required — free tier is 3,000 emails/month, 100/day, plenty for a volunteer association (notifications + password resets, not newsletters). In the dashboard, go to **API Keys** → create one (the "Sending access" permission is enough) and use it as `RESEND_KEY`. For `MAIL_FROM_ADDRESS` to send as your own domain (e.g. `noreply@yourdomain.it`) instead of Resend's shared test domain (`onboarding@resend.dev`, fine for trying it out), verify that domain under **Domains** — Resend walks you through the DNS records to add. If `MAIL_MAILER` ends up stuck on `smtp` with no `MAIL_HOST` configured, mail silently tries to connect to `127.0.0.1:2525` (the local dev default) and fails — this exact mix-up happened once in production (2026-11-28, issue-711) and surfaced as "invio email fallito" in the logs with a `Connection refused` to that address.
    | `OPENROUTER_API_KEY`    | your OpenRouter key                      | Required for the registration document scan; without it the feature fails gracefully, the rest of the app is unaffected |
    | `UPLOADS_DISK`          | `s3`                                     | **Required.** User-uploaded files (registration cards, fault photos) must not use the `public` (local disk) driver — Laravel Cloud's compute doesn't serve files written to local disk, so they 404 even after `storage:link`. See `R2_*` below. |
    | `R2_ACCESS_KEY_ID`      | from your Cloudflare R2 API token        |                                                            |
    | `R2_SECRET_ACCESS_KEY`  | from your Cloudflare R2 API token        |                                                            |
    | `R2_BUCKET`             | your R2 bucket name                      |                                                            |
    | `R2_ENDPOINT`           | `https://<account_id>.r2.cloudflarestorage.com` | Cloudflare account-specific S3 API endpoint         |
    | `R2_URL`                | leave empty, or any placeholder          | Not used for serving files anymore (see note below) — only the S3 driver's own config (key/secret/bucket/endpoint) matters |

    **Keep the R2 bucket private** (don't enable "Public Development URL" or attach a public custom domain). Links to uploaded files (`App\Support\UploadedFileUrl`) are generated as time-limited signed URLs (`Storage::disk('s3')->temporaryUrl()`), not permanent public links — a private bucket is what makes that meaningful. A public bucket would defeat the point: anyone with a guessed/leaked path could fetch the file directly, same exposure the signed-URL approach exists to avoid. This also applies to the database backups the backup command writes to this same disk — their filenames are predictable (`backups/backup-<timestamp>.json`), so they must never be reachable via a public bucket URL.
    | `TELEGRAM_BOT_TOKEN`    | token from @BotFather                    | Optional, for Telegram notifications (see step 6); without it the "Collega Telegram" section stays hidden, nothing else is affected |
    | `TELEGRAM_BOT_USERNAME` | your bot's @username                     | Shown to the user as the instruction to open in Telegram     |
    | `TELEGRAM_WEBHOOK_SECRET` | any random string                      | Must match the `secret_token` passed to Telegram's `setWebhook` call in step 6 |

3. **After deploying**, open the Laravel Cloud terminal and run:

    ```bash
    php artisan migrate --seed
    php artisan import:car-data
    php artisan make:admin
    ```

4. **Follow the interactive prompts** of `make:admin` to create the first admin

    Alternatively, in non-interactive mode (CI/CD):

    ```bash
    php artisan make:admin --email="your@email.com" --password="secure-password"
    ```

5. **Enable the scheduler** (for automatic email reports and notifications):
    - On Laravel Cloud, open the environment's **App cluster settings** (from the Commands tab, or the cluster settings entry under the environment), **General** tab
    - Turn on the **Scheduler** toggle ("Enabling the Laravel scheduler will wake your app to execute tasks when scheduled")
    - This is free and distinct from "Background processes" (a separate, always-on, paid resource) — don't create one just for this
    - Without this toggle, `app:send-summary-report` and `app:generate-notifications` never run automatically; running them manually from the Commands tab works regardless, which can make the toggle being off easy to miss
    - The "Scheduled tasks" panel in the same settings area lists the registered commands with their cron expressions as confirmation

6. **Telegram bot** (optional, for notifications alongside email):
    - Create a bot with [@BotFather](https://t.me/botfather) (`/newbot`), get the token and the bot's `@username`
    - Set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME` and a random `TELEGRAM_WEBHOOK_SECRET` (step 2 above)
    - Register the webhook once (replace the placeholders), from any machine with internet access. ⚠️ The `url` **must end in `/telegram/webhook`** — your bare domain is not enough. If you forget it, Telegram happily delivers updates to your homepage instead (200 OK, no error anywhere) and the bot silently never responds to anyone — this exact mistake happened once in production (2026-11-23) and took a while to diagnose precisely because nothing looked broken on Telegram's side:
        ```bash
        curl -F "url=https://your-domain.laravel.cloud/telegram/webhook" \
             -F "secret_token=<same value as TELEGRAM_WEBHOOK_SECRET>" \
             "https://api.telegram.org/bot<TELEGRAM_BOT_TOKEN>/setWebhook"
        ```
    - Verify it actually points at the right path:
        ```bash
        curl "https://api.telegram.org/bot<TELEGRAM_BOT_TOKEN>/getWebhookInfo"
        ```
        Check the `url` field ends in `/telegram/webhook`, and `last_error_message` is absent.
    - Each user can then link their own Telegram account from **Impostazioni → Notifiche** in the app

## Useful commands

| Command                                          | What it does                                                    |
| :------------------------------------------------ | :------------------------------------------------------------------ |
| `php artisan make:admin`                         | Creates the first admin user (lead of the default group)         |
| `php artisan import:car-data`                    | Imports car brands and models                                    |
| `php artisan app:send-summary-report`            | Sends a manual report                                             |
| `php artisan app:generate-notifications`         | Generates in-app notifications (deadlines, faults, equipment)     |
| `php artisan app:generate-notifications --email` | Generates notifications + sends automatic emails                  |
| `php artisan app:backup-database`                | Creates a JSON database backup                                    |
| `php artisan app:verify-backup`                  | Checks the latest backup isn't missing, stale or truncated        |
| `php artisan app:restore-database {file?} {--force}` | **Destructive.** Restores the database from a backup (latest if no filename given). Asks for confirmation unless `--force` is passed |
| `php artisan app:prune-backups`                  | Deletes backups older than the retention window (30 days)         |
| `php artisan schedule:run`                       | Runs scheduled commands                                           |

### Disaster recovery

Backups run automatically every day (3:00 create, 3:15 verify, 3:30 prune), stored on the `UPLOADS_DISK` (R2 in production — persistent across deploys, unlike local disk). If the Laravel Cloud **Scheduler** toggle is off, none of this runs silently; `app:verify-backup` only catches a missing/stale backup, not a disabled scheduler itself, so check that toggle first if backups seem to have stopped.

To restore in an emergency, run (via Laravel Cloud's console/SSH):
```
php artisan app:restore-database
```
This picks the most recent backup and asks for confirmation before overwriting all current data. Pass a specific filename (as stored under `backups/` on the uploads disk) to restore an older one instead. There is no restore button in the UI — this is deliberately CLI-only given how destructive it is.
