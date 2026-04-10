<!-- Search Users -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/friends" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Mes amis
    </a>

    <h1 class="page-title mb-6">Chercher des amis</h1>

    <!-- Search Form -->
    <form method="GET" action="/friends/search" class="mb-6">
        <div class="relative">
            <svg class="w-5 h-5 absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
                   class="input pl-12" placeholder="Chercher par pseudo…" autofocus>
        </div>
    </form>

    <!-- Results -->
    <?php if ($q): ?>
        <?php if (empty($results)): ?>
        <div class="card p-8">
            <div class="empty-state">
                <div class="text-4xl mb-3">🔍</div>
                <p class="font-semibold text-gray-600">Aucun résultat</p>
                <p class="text-sm text-gray-400">Essaie un autre pseudo</p>
            </div>
        </div>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($results as $r): ?>
            <div class="card p-4">
                <div class="flex items-center gap-3">
                    <div class="avatar" style="background-color: <?= $r['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($r['username'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($r['username']) ?></p>
                    </div>
                    <?php if ($r['friendship_status'] === 'accepted'): ?>
                        <span class="badge bg-green-100 text-green-600">✓ Amis</span>
                    <?php elseif ($r['friendship_status'] === 'pending'): ?>
                        <span class="badge bg-yellow-100 text-yellow-700">⏳ En attente</span>
                    <?php else: ?>
                        <form method="POST" action="/friends/add/<?= $r['id'] ?>">
                            <button class="btn-primary btn-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                Ajouter
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    <?php else: ?>
    <div class="card p-8">
        <div class="empty-state">
            <div class="text-4xl mb-3">👆</div>
            <p class="text-sm text-gray-400">Tape le pseudo d'un utilisateur pour le trouver</p>
        </div>
    </div>
    <?php endif; ?>
</div>
