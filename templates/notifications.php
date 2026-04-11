<!-- Notifications -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <h1 class="page-title mb-6 flex items-center gap-2">
        <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        Notifications
    </h1>

    <?php if (empty($notifications)): ?>
    <div class="card p-8">
        <div class="empty-state">
            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </div>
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
                    <?php
                    switch($notif['type']) {
                        case 'friend_request': echo '<svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>'; break;
                        case 'friend_accepted': echo '<svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'; break;
                        case 'project_invite': echo '<svg class="w-5 h-5 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>'; break;
                        default: echo '<svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>';
                    }
                    ?>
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
