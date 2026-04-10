<!-- Project Detail -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/dashboard" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-4 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Mes projets
    </a>

    <!-- Project Header -->
    <div class="card p-5 mb-4 bg-gradient-to-br from-primary-500 to-primary-600 text-white border-0">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-xl font-extrabold"><?= htmlspecialchars($project['name']) ?></h1>
                <?php if ($project['description']): ?>
                <p class="text-primary-100 text-sm mt-1"><?= htmlspecialchars($project['description']) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($isAdmin): ?>
            <a href="/projects/<?= $project['id'] ?>/settings" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-3 gap-4 mt-5">
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= number_format($totalExpenses, 2, ',', ' ') ?></p>
                <p class="text-primary-200 text-xs mt-0.5"><?= $project['currency'] ?> total</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= count($expenses) ?></p>
                <p class="text-primary-200 text-xs mt-0.5">dépenses</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= count($members) ?></p>
                <p class="text-primary-200 text-xs mt-0.5">membres</p>
            </div>
        </div>
    </div>

    <!-- Members -->
    <div class="card p-4 mb-4">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">Membres</h3>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($members as $m): ?>
            <div class="flex items-center gap-2 bg-gray-50 rounded-full pl-1 pr-3 py-1">
                <div class="avatar-sm" style="background-color: <?= $m['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($m['username'], 0, 1)) ?>
                </div>
                <span class="text-sm font-medium"><?= htmlspecialchars($m['username']) ?></span>
                <?php if ($m['is_admin']): ?>
                <span class="text-[10px] text-primary-500 font-bold">ADMIN</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Settlements (Qui doit combien à qui) -->
    <?php if (!empty($settlements)): ?>
    <div class="card p-4 mb-4">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">💸 Remboursements simplifiés</h3>
        <div class="space-y-3">
            <?php foreach ($settlements as $s): ?>
            <?php
                $fromUser = $memberMap[$s['from']] ?? ['username' => '?', 'avatar_color' => '#999'];
                $toUser = $memberMap[$s['to']] ?? ['username' => '?', 'avatar_color' => '#999'];
            ?>
            <div class="flex items-center gap-2 p-3 bg-amber-50 rounded-xl border border-amber-100">
                <div class="avatar-sm" style="background-color: <?= $fromUser['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($fromUser['username'], 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm">
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($fromUser['username']) ?></span>
                        <span class="text-gray-500">doit</span>
                        <span class="font-bold text-primary-600"><?= number_format($s['amount'], 2, ',', ' ') ?> €</span>
                        <span class="text-gray-500">à</span>
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($toUser['username']) ?></span>
                    </p>
                </div>
                <div class="avatar-sm" style="background-color: <?= $toUser['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($toUser['username'], 0, 1)) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php elseif (!empty($expenses)): ?>
    <div class="card p-4 mb-4">
        <div class="flex items-center gap-3 p-3 bg-green-50 rounded-xl border border-green-100">
            <span class="text-2xl">✅</span>
            <p class="text-sm font-medium text-green-700">Tout est équilibré ! Aucun remboursement nécessaire.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Expenses List -->
    <div class="mb-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Dépenses</h3>
            <a href="/projects/<?= $project['id'] ?>/expenses/add" class="btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Ajouter
            </a>
        </div>

        <?php if (empty($expenses)): ?>
        <div class="card p-8">
            <div class="empty-state">
                <div class="text-4xl mb-3">💰</div>
                <p class="font-semibold text-gray-600 mb-1">Aucune dépense</p>
                <p class="text-sm text-gray-400">Ajoute la première dépense du projet</p>
            </div>
        </div>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($expenses as $expense): ?>
            <div class="card p-4">
                <div class="flex items-start gap-3">
                    <div class="avatar-sm flex-shrink-0" style="background-color: <?= $expense['paid_by_color'] ?>">
                        <?= strtoupper(mb_substr($expense['paid_by_name'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($expense['title']) ?></p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Payé par <span class="font-medium"><?= htmlspecialchars($expense['paid_by_name']) ?></span>
                                    · <?= date('d/m', strtotime($expense['created_at'])) ?>
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0 ml-2">
                                <p class="font-bold text-gray-900"><?= number_format($expense['amount'], 2, ',', ' ') ?> €</p>
                            </div>
                        </div>
                    </div>
                    <?php if ($isAdmin || $expense['paid_by'] == $user['id']): ?>
                    <form method="POST" action="/expenses/<?= $expense['id'] ?>/delete"
                          onsubmit="return confirm('Supprimer cette dépense ?')">
                        <button class="text-gray-300 hover:text-red-500 transition-colors p-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
