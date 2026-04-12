<!-- Notifications -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <h1 class="page-title mb-6">🔔 Notifications</h1>

    <?php if (empty($notifications)): ?>
    <div class="card p-8">
        <div class="empty-state">
            <div class="text-5xl mb-4">🔕</div>
            <p class="font-semibold text-gray-600 mb-2">Aucune notification</p>
            <p class="text-sm text-gray-400">Tu recevras des notifications pour les demandes d'amis et projets</p>
        </div>
    </div>
    <?php else: ?>
    <div class="space-y-2">
        <?php foreach ($notifications as $notif): ?>
        <a href="<?= $notif['link'] ?: '#' ?>"
           class="card p-4 block <?= $notif['is_read'] ? 'opacity-60' : '' ?> hover:shadow-md transition-all">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0
                    <?php
                    switch($notif['type']) {
                        case 'friend_request': echo 'bg-blue-100'; break;
                        case 'friend_accepted': echo 'bg-green-100'; break;
                        case 'project_invite': echo 'bg-primary-100'; break;
                        default: echo 'bg-gray-100';
                    }
                    ?>">
                    <span class="text-lg">
                    <?php
                    switch($notif['type']) {
                        case 'friend_request': echo '👋'; break;
                        case 'friend_accepted': echo '🤝'; break;
                        case 'project_invite': echo '📋'; break;
                        default: echo '🔔';
                    }
                    ?>
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-900 <?= $notif['is_read'] ? '' : 'font-semibold' ?>">
                        <?= htmlspecialchars($notif['message']) ?>
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                        <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                    </p>
                </div>
                <?php if (!$notif['is_read']): ?>
                <div class="w-2.5 h-2.5 bg-primary-500 rounded-full flex-shrink-0 mt-1.5"></div>
                <?php endif; ?>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
