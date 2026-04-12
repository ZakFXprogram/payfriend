<!-- Dashboard -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="text-sm text-gray-500">Bonjour 👋</p>
            <h1 class="text-2xl font-extrabold text-gray-900"><?= htmlspecialchars($user['username']) ?></h1>
        </div>
        <a href="/logout" class="w-10 h-10 bg-gray-100 rounded-xl flex items-center justify-center text-gray-500 hover:bg-gray-200 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        </a>
    </div>

    <!-- Balance Summary -->
    <div class="grid grid-cols-2 gap-3 mb-6">
        <div class="card p-4 border-l-4 border-l-green-400">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                    <span class="text-lg">📈</span>
                </div>
                <div>
                    <p class="text-lg font-bold text-green-600"><?= number_format($debtTotals['owed'], 2, ',', ' ') ?> €</p>
                    <p class="text-xs text-gray-500">On me doit</p>
                </div>
            </div>
        </div>
        <div class="card p-4 border-l-4 border-l-red-400">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center">
                    <span class="text-lg">📉</span>
                </div>
                <div>
                    <p class="text-lg font-bold text-red-500"><?= number_format($debtTotals['owes'], 2, ',', ' ') ?> €</p>
                    <p class="text-xs text-gray-500">Je dois</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 gap-3 mb-6">
        <a href="/friends" class="card p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                    <span class="text-lg">👥</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900"><?= $friendsCount ?></p>
                    <p class="text-xs text-gray-500">Amis</p>
                </div>
            </div>
            <?php if ($pendingRequests > 0): ?>
            <div class="mt-2">
                <span class="badge bg-red-100 text-red-600"><?= $pendingRequests ?> en attente</span>
            </div>
            <?php endif; ?>
        </a>
        <a href="/projects/create" class="card p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-primary-100 rounded-xl flex items-center justify-center">
                    <span class="text-lg">📁</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900"><?= count($projects) ?></p>
                    <p class="text-xs text-gray-500">Projets</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Projects List -->
    <div class="mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="section-title mb-0">Mes projets</h2>
            <a href="/projects/create" class="text-primary-500 text-sm font-semibold hover:underline">+ Nouveau</a>
        </div>

        <?php if (empty($projects)): ?>
        <div class="card p-8">
            <div class="empty-state">
                <div class="text-5xl mb-4">📝💰</div>
                <p class="font-semibold text-gray-600 mb-2">Aucun projet</p>
                <p class="text-sm text-gray-400 mb-4">Crée ton premier projet pour commencer à partager les dépenses</p>
                <a href="/projects/create" class="btn-primary btn-sm">Créer un projet</a>
            </div>
        </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($projects as $project): ?>
            <a href="/projects/<?= $project['id'] ?>" class="card p-4 block hover:shadow-md transition-all">
                <div class="flex items-start justify-between">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-gray-900 truncate"><?= htmlspecialchars($project['name']) ?></h3>
                            <?php if ($project['is_admin']): ?>
                            <span class="badge bg-primary-100 text-primary-600 text-[10px]">Admin</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3 mt-1.5 text-xs text-gray-500">
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <?= $project['member_count'] ?> membres
                            </span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                <?= $project['expense_count'] ?> dépenses
                            </span>
                        </div>
                    </div>
                    <div class="text-right ml-3 flex-shrink-0">
                        <p class="text-lg font-bold text-gray-900"><?= number_format($project['total_expenses'], 2, ',', ' ') ?> €</p>
                        <p class="text-xs text-gray-400"><?= $project['currency'] ?></p>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
