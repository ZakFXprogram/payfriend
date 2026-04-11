<!-- Dashboard -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="text-sm text-gray-400">Bonjour</p>
            <h1 class="text-2xl font-extrabold text-gray-900"><?= htmlspecialchars($user['username']) ?></h1>
        </div>
        <a href="/profile" class="w-10 h-10 rounded-full flex items-center justify-center overflow-hidden border-2 border-gray-200 hover:border-primary-300 transition-colors">
            <?php if (!empty($user['profile_photo'])): ?>
            <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="" class="w-full h-full object-cover">
            <?php else: ?>
            <div class="w-full h-full flex items-center justify-center text-white font-bold text-sm" style="background-color: <?= $user['avatar_color'] ?>">
                <?= strtoupper(mb_substr($user['username'], 0, 1)) ?>
            </div>
            <?php endif; ?>
        </a>
    </div>

    <!-- Balance Summary -->
    <div class="grid grid-cols-2 gap-3 mb-6">
        <div class="card p-4 border-l-4 border-l-emerald-400">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-emerald-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                </div>
                <div>
                    <p class="text-lg font-bold text-emerald-600"><?= number_format($debtTotals['owed'], 2, ',', ' ') ?> €</p>
                    <p class="text-xs text-gray-400">On me doit</p>
                </div>
            </div>
        </div>
        <div class="card p-4 border-l-4 border-l-red-400">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                </div>
                <div>
                    <p class="text-lg font-bold text-red-500"><?= number_format($debtTotals['owes'], 2, ',', ' ') ?> €</p>
                    <p class="text-xs text-gray-400">Je dois</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 gap-3 mb-6">
        <a href="/friends" class="card p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900"><?= $friendsCount ?></p>
                    <p class="text-xs text-gray-400">Amis</p>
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
                <div class="w-10 h-10 bg-violet-50 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900"><?= count($projects) ?></p>
                    <p class="text-xs text-gray-400">Projets</p>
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
                <div class="w-16 h-16 bg-violet-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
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
                            <span class="badge bg-violet-100 text-violet-600 text-[10px]">Admin</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3 mt-1.5 text-xs text-gray-400">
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
