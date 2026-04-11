<!-- Friends List -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="page-title">Mes amis</h1>
        <a href="/friends/search" class="btn-primary btn-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            Chercher
        </a>
    </div>

    <!-- Pending Requests Received -->
    <?php if (!empty($pendingReceived)): ?>
    <div class="mb-6">
        <h2 class="section-title flex items-center gap-2">
            Demandes reçues
            <span class="badge bg-red-100 text-red-600"><?= count($pendingReceived) ?></span>
        </h2>
        <div class="space-y-2">
            <?php foreach ($pendingReceived as $req): ?>
            <div class="card p-4">
                <div class="flex items-center gap-3">
                    <div class="avatar" style="background-color: <?= $req['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($req['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($req['username']) ?></p>
                        <p class="text-xs text-gray-500">Veut être ton ami</p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="/friends/accept/<?= $req['friendship_id'] ?>">
                            <button class="w-9 h-9 bg-green-100 rounded-xl flex items-center justify-center text-green-600 hover:bg-green-200 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </form>
                        <form method="POST" action="/friends/reject/<?= $req['friendship_id'] ?>">
                            <button class="w-9 h-9 bg-red-100 rounded-xl flex items-center justify-center text-red-600 hover:bg-red-200 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Pending Sent -->
    <?php if (!empty($pendingSent)): ?>
    <div class="mb-6">
        <h2 class="section-title text-gray-500">Demandes envoyées</h2>
        <div class="space-y-2">
            <?php foreach ($pendingSent as $req): ?>
            <div class="card p-4">
                <div class="flex items-center gap-3">
                    <div class="avatar" style="background-color: <?= $req['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($req['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($req['username']) ?></p>
                        <p class="text-xs text-gray-400">En attente…</p>
                    </div>
                    <span class="badge bg-yellow-100 text-yellow-700">⏳ En attente</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Friends List -->
    <div>
        <h2 class="section-title">Amis (<?= count($friends) ?>)</h2>
        <?php if (empty($friends)): ?>
        <div class="card p-8">
            <div class="empty-state">
                <div class="w-16 h-16 bg-blue-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
                <p class="font-semibold text-gray-600 mb-2">Pas encore d'amis</p>
                <p class="text-sm text-gray-400 mb-4">Cherche des utilisateurs pour les ajouter en amis</p>
                <a href="/friends/search" class="btn-primary btn-sm">Chercher des amis</a>
            </div>
        </div>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($friends as $friend): ?>
            <div class="card p-4">
                <div class="flex items-center gap-3">
                    <div class="avatar" style="background-color: <?= $friend['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($friend['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($friend['username']) ?></p>
                    </div>
                    <form method="POST" action="/friends/remove/<?= $friend['id'] ?>"
                          onsubmit="return confirm('Retirer cet ami ?')">
                        <button class="text-gray-400 hover:text-red-500 transition-colors p-1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
