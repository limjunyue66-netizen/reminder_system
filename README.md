# Telegram Reminder Management System

Core PHP + MySQL reminder automation for Telegram Bot API.

## Requirements
- PHP 8+
- MySQL/MariaDB
- cPanel cron access

## Installation
1. Import [database.sql](./database.sql) into MySQL.
2. Configure bot values in `config/local.php` (or environment variables):
   - set `TELEGRAM_BOT_TOKEN`
   - set `CRON_SECRET`
3. Confirm [config/database.php](./config/database.php) matches your DB credentials.
4. Open `/admin/login.php` and sign in with:
   - username: `admin`
   - password: `Admin@1234`

## Telegram Bot Setup
1. Message **BotFather** on Telegram.
2. Create a bot and copy the token.
3. Put the token into `TELEGRAM_BOT_TOKEN`.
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

## Notes
- All forms use PDO prepared statements.
- Reminder messages are sent in sequence with a short delay.
- Reminder statuses update to `sent`, `failed`, or `partial`.
