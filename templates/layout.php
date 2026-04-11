<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#f97316">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="PayFriend">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-180.png">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
    <title>PayFriend</title>
</head>
<body class="safe-top safe-bottom min-h-screen flex flex-col">

    <?php if (!empty($flash)): ?>
    <div id="flash-message" class="fixed top-4 left-4 right-4 z-50 animate-slide-down">
        <div class="rounded-xl p-4 shadow-lg backdrop-blur-sm <?= $flash['type'] === 'error'
            ? 'bg-red-50 border border-red-200 text-red-700'
            : 'bg-green-50 border border-green-200 text-green-700' ?>">
            <div class="flex items-center gap-3">
                <span class="text-lg"><?= $flash['type'] === 'error' ? '⚠️' : '✅' ?></span>
                <p class="text-sm font-medium flex-1"><?= htmlspecialchars($flash['message']) ?></p>
                <button onclick="this.closest('#flash-message').remove()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </div>
    <script>setTimeout(() => document.getElementById('flash-message')?.remove(), 4000);</script>
    <?php endif; ?>

    <main class="flex-1 pb-20">
        <?= $content ?>
    </main>

    <?php if (!empty($user)): ?>
    <!-- Bottom Navigation -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-lg border-t border-gray-200 z-40 safe-bottom">
        <div class="max-w-lg mx-auto flex items-center justify-around py-2 px-2">
            <?php
            $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $navItems = [
                ['href' => '/dashboard', 'icon' => 'home', 'label' => 'Accueil'],
                ['href' => '/friends', 'icon' => 'users', 'label' => 'Amis'],
                ['href' => '/projects/create', 'icon' => 'plus', 'label' => 'Nouveau'],
                ['href' => '/notifications', 'icon' => 'bell', 'label' => 'Notifs'],
                ['href' => '/profile', 'icon' => 'profile', 'label' => 'Profil'],
            ];
            foreach ($navItems as $item):
                $isActive = str_starts_with($currentPath, $item['href']);
            ?>
            <a href="<?= $item['href'] ?>" class="nav-item <?= $isActive ? 'active' : '' ?>">
                <?php if ($item['icon'] === 'home'): ?>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <?php elseif ($item['icon'] === 'users'): ?>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <?php elseif ($item['icon'] === 'plus'): ?>
                    <div class="w-12 h-12 -mt-5 bg-primary-500 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-500/30">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    </div>
                <?php elseif ($item['icon'] === 'bell'): ?>
                    <div class="relative">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <?php if (!empty($notif_count) && $notif_count > 0): ?>
                        <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 rounded-full text-white text-[10px] flex items-center justify-center font-bold"><?= $notif_count > 9 ? '9+' : $notif_count ?></span>
                        <?php endif; ?>
                    </div>
                <?php elseif ($item['icon'] === 'profile'): ?>
                    <?php if (!empty($user['profile_photo'])): ?>
                    <div class="w-7 h-7 rounded-full overflow-hidden border-2 <?= $isActive ? 'border-primary-500' : 'border-gray-200' ?>">
                        <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="" class="w-full h-full object-cover">
                    </div>
                    <?php else: ?>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <?php endif; ?>
                <?php endif; ?>
                <span class="<?= $item['icon'] === 'plus' ? 'mt-1' : '' ?>"><?= $item['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php endif; ?>

    <script src="/js/app.js"></script>
</body>
</html>
