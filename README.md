# Telegram Reminder Management System

Core PHP + MySQL reminder automation for Telegram Bot API.

![Admin login](docs/screenshots/login.png)

## Features
- Admin dashboard with reminder status stats
- Schedule reminders to one or more Telegram chat IDs
- Cron-based delivery with send logs
- User/chat management helpers

## Screenshots

| Login | Dashboard |
|:---:|:---:|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Reminders | Users |
|:---:|:---:|
| ![Reminders](docs/screenshots/reminders.png) | ![Users](docs/screenshots/users.png) |

## Requirements
- PHP 8+
- MySQL/MariaDB
- cPanel cron access (or any cron that can run PHP / hit a URL)

## Installation
1. Import [database.sql](./database.sql) into MySQL.
2. Copy config templates and fill in real values:
   - `cp config/database.example.php config/database.php`
   - `cp config/local.php.example config/local.php`
3. Edit `config/database.php` with your MySQL credentials.
4. Edit `config/local.php`:
   - set `TELEGRAM_BOT_TOKEN`
   - set `CRON_SECRET`
5. Open `/admin/login.php` and sign in with:
   - username: `admin`
   - password: `Admin@1234`

Change the default admin password after first login.

## Telegram Bot Setup
1. Message **BotFather** on Telegram.
2. Create a bot and copy the token.
3. Put the token into `TELEGRAM_BOT_TOKEN` in `config/local.php`.
4. Start a chat with your bot and get each recipient's `chat_id`.

## Cron Job
Run every minute:

```bash
php /path/to/Reminder_system/cron/send_reminders.php
```

If using web cron, call:

```text
https://your-domain.com/Reminder_system/cron/send_reminders.php?secret=YOUR_CRON_SECRET
```

## Project layout
```text
admin/          Login + dashboard
reminders/      Create / edit / list reminders
users/          Telegram users / chat IDs
cron/           Scheduled sender
config/         App + DB config (examples only in git)
docs/screenshots/  UI screenshots
```

## Security notes
- Never commit `config/database.php` or `config/local.php`.
- Use the `.example` files as templates.
- All forms use PDO prepared statements.

## License
MIT — see [LICENSE](./LICENSE).
