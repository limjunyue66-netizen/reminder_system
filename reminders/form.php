<?php
declare(strict_types=1);

$reminder = $reminder ?? [
    'id' => 0,
    'title' => '',
    'scheduled_time' => '',
];
$reminderMessages = $reminderMessages ?? [];
$selectedChatIds = $selectedChatIds ?? [];
$usersList = $usersList ?? [];
$formAction = $formAction ?? (SITE_URL . '/reminders/save.php');
$pageTitle = $pageTitle ?? 'Reminder';
$reminderTemplates = [
    [
        'icon' => 'fa-sun',
        'name' => 'Morning Follow-up',
        'title' => 'Morning Task Reminder',
        'messages' => [
            'Good morning! Here is your task reminder for today.',
            'Please review your pending items before noon.',
            'Reply once you complete your main task.',
        ],
    ],
    [
        'icon' => 'fa-briefcase',
        'name' => 'Work Deadline',
        'title' => 'Deadline Alert',
        'messages' => [
            'Your deadline is coming soon.',
            'Please submit your work before the cutoff time.',
            'If you need support, contact the team lead now.',
        ],
    ],
    [
        'icon' => 'fa-heart-pulse',
        'name' => 'Health Check',
        'title' => 'Health Routine Reminder',
        'messages' => [
            'Time to take a short break and stretch.',
            'Drink water and rest your eyes for a few minutes.',
            'Resume your work after the break.',
        ],
    ],
];
$quickMessageTemplates = [
    ['icon' => '🔔', 'label' => 'General Reminder', 'message' => 'Please check your scheduled task now.'],
    ['icon' => '✅', 'label' => 'Task Completion', 'message' => 'Please complete your task before the deadline.'],
    ['icon' => '📌', 'label' => 'Important Notice', 'message' => 'Important update: please review this item today.'],
    ['icon' => '💧', 'label' => 'Health Break', 'message' => 'Take a short break, drink water, and continue after 5 minutes.'],
    ['icon' => '⏰', 'label' => 'Time Alert', 'message' => 'Time is almost up. Please submit your work now.'],
    ['icon' => '📅', 'label' => 'Meeting Reminder', 'message' => 'Reminder: your meeting starts soon, please be ready.'],
];

if (!$reminderMessages) {
    $reminderMessages = [
        ['sort_order' => 1, 'message_text' => ''],
    ];
}
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white">
        <strong><?= e($pageTitle) ?></strong>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e($formAction) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $reminder['id'] ?>">

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label">Reminder Title</label>
                    <input type="text" name="title" class="form-control" value="<?= e($reminder['title']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Scheduled Time</label>
                    <input type="datetime-local" name="scheduled_time" class="form-control" value="<?= e($reminder['scheduled_time']) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Sender Bot Token</label>
                <div class="input-group">
                    <input type="password" id="reminderBotToken" name="bot_token" class="form-control" value="<?= e($reminder['bot_token'] ?? TELEGRAM_BOT_TOKEN) ?>" required>
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="#reminderBotToken">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <div class="form-text">This reminder will be sent by this bot token.</div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Reminder Templates</label>
                    <small class="text-muted">Click a template to auto-fill title and messages</small>
                </div>
                <div class="template-grid">
                    <?php foreach ($reminderTemplates as $template): ?>
                        <button
                            type="button"
                            class="template-card"
                            data-apply-template
                            data-template-title="<?= e($template['title']) ?>"
                            data-template-messages="<?= e(json_encode($template['messages'], JSON_UNESCAPED_UNICODE)) ?>"
                        >
                            <span class="template-icon"><i class="fa-solid <?= e($template['icon']) ?>"></i></span>
                            <span class="template-content">
                                <span class="template-name"><?= e($template['name']) ?></span>
                                <span class="template-title"><?= e($template['title']) ?></span>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label d-block">Target Users</label>
                <?php if ($usersList): ?>
                    <div class="recipient-box">
                        <div class="row g-2">
                            <?php foreach ($usersList as $user): ?>
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label class="recipient-item">
                                        <input class="form-check-input me-2" type="checkbox" name="recipient_chat_ids[]" value="<?= e($user['chat_id']) ?>" <?= in_array($user['chat_id'], $selectedChatIds, true) ? 'checked' : '' ?>>
                                        <span>
                                            <strong><?= e($user['name']) ?></strong>
                                            <span class="text-muted d-block small"><?= e($user['chat_id']) ?></span>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        No users found yet. Please add Telegram users first.
                        <a href="<?= e(SITE_URL) ?>/users/form.php" class="alert-link">Add user</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label mb-0">Messages in Sequence</label>
                <button type="button" class="btn btn-outline-primary btn-sm" data-add-message>Add Message</button>
            </div>

            <div class="quick-message-grid mb-3">
                <?php foreach ($quickMessageTemplates as $template): ?>
                    <button
                        type="button"
                        class="quick-message-chip"
                        data-add-template-message
                        data-template-message="<?= e($template['icon'] . ' ' . $template['message']) ?>"
                    >
                        <span class="quick-message-icon"><?= e($template['icon']) ?></span>
                        <span class="quick-message-text"><?= e($template['label']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div id="messageRows">
                <?php foreach ($reminderMessages as $index => $message): ?>
                    <div class="message-row row g-2 align-items-start mb-3">
                        <div class="col-md-2">
                            <label class="form-label message-label">Message <?= (int) ($index + 1) ?></label>
                            <input type="number" name="sort_order[]" class="form-control" min="1" value="<?= (int) ($message['sort_order'] ?? $index + 1) ?>" data-message-order>
                        </div>
                        <div class="col-md-9">
                            <textarea name="message_text[]" class="form-control" rows="3" required><?= e($message['message_text'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-danger w-100" data-remove-message>
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary">Save Reminder</button>
                <a class="btn btn-outline-secondary" href="<?= e(SITE_URL) ?>/reminders/index.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script type="text/template" id="messageTemplate">
    <div class="message-row row g-2 align-items-start mb-3">
        <div class="col-md-2">
            <label class="form-label message-label">Message __INDEX__</label>
            <input type="number" name="sort_order[]" class="form-control" min="1" value="__INDEX__" data-message-order>
        </div>
        <div class="col-md-9">
            <textarea name="message_text[]" class="form-control" rows="3" required></textarea>
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button type="button" class="btn btn-outline-danger w-100" data-remove-message>
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</script>
