<!-- Project Detail -->
<div class="max-w-lg mx-auto px-4 pt-6" id="project-container" data-project-id="<?= $project['id'] ?>">
    <div class="flex items-center justify-between mb-4">
        <a href="/dashboard" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 text-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Mes projets
        </a>
        <button onclick="window.location.reload()" class="w-9 h-9 bg-gray-100 rounded-xl flex items-center justify-center hover:bg-gray-200 transition-colors" title="Rafraîchir">
            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        </button>
    </div>

    <!-- Auto-refresh banner -->
    <div id="update-banner" class="hidden mb-4 p-3 bg-primary-50 border border-primary-200 rounded-xl flex items-center justify-between cursor-pointer" onclick="window.location.reload()">
        <div class="flex items-center gap-2">
            <span class="text-lg">🔔</span>
            <p class="text-sm font-medium text-primary-700">Nouvelles dépenses détectées !</p>
        </div>
        <span class="text-xs font-semibold text-primary-500">Rafraîchir</span>
    </div>

    <!-- Project Header -->
    <div class="card p-5 mb-4 bg-gradient-to-br from-slate-700 to-slate-800 text-white border-0">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-xl font-extrabold"><?= htmlspecialchars($project['name']) ?></h1>
                <?php if ($project['description']): ?>
                <p class="text-slate-300 text-sm mt-1"><?= htmlspecialchars($project['description']) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($isAdmin): ?>
            <a href="/projects/<?= $project['id'] ?>/settings" class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center hover:bg-white/20 transition-colors flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-3 gap-4 mt-5">
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= number_format($totalExpenses, 2, ',', ' ') ?></p>
                <p class="text-slate-400 text-xs mt-0.5"><?= $project['currency'] ?> total</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= count($expenses) ?></p>
                <p class="text-slate-400 text-xs mt-0.5">dépenses</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-extrabold"><?= count($members) ?></p>
                <p class="text-slate-400 text-xs mt-0.5">membres</p>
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

    <!-- Pending Debt Settlements -->
    <?php if (!empty($pendingSettlements)): ?>
    <div class="card p-4 mb-4">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">⏳ Règlements en attente</h3>
        <div class="space-y-3">
            <?php foreach ($pendingSettlements as $ps): ?>
            <div class="p-3 bg-yellow-50 rounded-xl border border-yellow-200">
                <div class="flex items-center gap-2 mb-2">
                    <div class="avatar-sm" style="background-color: <?= $ps['from_color'] ?>">
                        <?= strtoupper(mb_substr($ps['from_username'], 0, 1)) ?>
                    </div>
                    <p class="text-sm flex-1">
                        <span class="font-bold"><?= htmlspecialchars($ps['from_username']) ?></span>
                        <span class="text-gray-500">a remboursé</span>
                        <span class="font-bold text-primary-600"><?= number_format($ps['amount'], 2, ',', ' ') ?> €</span>
                        <span class="text-gray-500">à</span>
                        <span class="font-bold"><?= htmlspecialchars($ps['to_username']) ?></span>
                    </p>
                    <div class="avatar-sm" style="background-color: <?= $ps['to_color'] ?>">
                        <?= strtoupper(mb_substr($ps['to_username'], 0, 1)) ?>
                    </div>
                </div>
                <?php if ($ps['to_user_id'] == $user['id']): ?>
                <div class="flex gap-2 mt-2">
                    <form method="POST" action="/settlements/<?= $ps['id'] ?>/confirm" class="flex-1">
                        <button type="submit" class="w-full py-2 bg-green-500 text-white text-sm font-semibold rounded-xl hover:bg-green-600 transition-colors">✅ Confirmer</button>
                    </form>
                    <form method="POST" action="/settlements/<?= $ps['id'] ?>/reject" class="flex-1">
                        <button type="submit" class="w-full py-2 bg-red-500 text-white text-sm font-semibold rounded-xl hover:bg-red-600 transition-colors">❌ Refuser</button>
                    </form>
                </div>
                <?php else: ?>
                <p class="text-xs text-yellow-600 mt-1">⏳ En attente de validation par <?= htmlspecialchars($ps['to_username']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Settlements (Qui doit combien à qui) -->
    <?php if (!empty($settlements)): ?>
    <div class="card p-4 mb-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                Remboursements
            </h3>
            <div class="flex gap-1.5">
                <button id="filter-my-dues" onclick="toggleFilter('dues')" class="text-xs font-semibold px-3 py-1 rounded-full bg-gray-100 text-gray-500 hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                    Mes dûs
                </button>
                <button id="filter-my-debts" onclick="toggleFilter('debts')" class="text-xs font-semibold px-3 py-1 rounded-full bg-gray-100 text-gray-500 hover:bg-red-50 hover:text-red-600 transition-colors">
                    Mes dettes
                </button>
            </div>
        </div>
        <div class="space-y-3" id="settlements-list">
            <?php foreach ($settlements as $i => $s): ?>
            <?php
                $fromUser = $memberMap[$s['from']] ?? ['username' => '?', 'avatar_color' => '#999'];
                $toUser = $memberMap[$s['to']] ?? ['username' => '?', 'avatar_color' => '#999'];
                $isMyDebt = ($s['from'] == $user['id']);
                $isMyDue = ($s['to'] == $user['id']);
            ?>
            <div class="settlement-item flex items-center gap-2 p-3 rounded-xl border <?= $isMyDebt ? 'bg-red-50 border-red-100' : ($isMyDue ? 'bg-emerald-50 border-emerald-100' : 'bg-gray-50 border-gray-100') ?> <?= $i >= 5 ? 'hidden-settlement' : '' ?>"
                 data-from="<?= $s['from'] ?>" data-to="<?= $s['to'] ?>" style="<?= $i >= 5 ? 'display:none;' : '' ?>">
                <div class="avatar-sm flex-shrink-0" style="background-color: <?= $fromUser['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($fromUser['username'], 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm">
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($fromUser['username']) ?></span>
                        <span class="text-gray-400">doit</span>
                        <span class="font-bold <?= $isMyDebt ? 'text-red-600' : ($isMyDue ? 'text-emerald-600' : 'text-gray-900') ?>"><?= number_format($s['amount'], 2, ',', ' ') ?> €</span>
                        <span class="text-gray-400">à</span>
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($toUser['username']) ?></span>
                    </p>
                </div>
                <?php if ($s['from'] == $user['id']): ?>
                <form method="POST" action="/projects/<?= $project['id'] ?>/settle" class="flex-shrink-0">
                    <input type="hidden" name="to_user_id" value="<?= $s['to'] ?>">
                    <input type="hidden" name="amount" value="<?= $s['amount'] ?>">
                    <button type="submit" onclick="return confirm('Marquer comme remboursé ?')" class="px-3 py-1.5 bg-emerald-500 text-white text-xs font-semibold rounded-lg hover:bg-emerald-600 transition-colors">
                        Régler
                    </button>
                </form>
                <?php else: ?>
                <div class="avatar-sm flex-shrink-0" style="background-color: <?= $toUser['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($toUser['username'], 0, 1)) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($settlements) > 5): ?>
        <button id="show-more-settlements" onclick="toggleAllSettlements()" class="mt-3 w-full py-2 text-sm font-semibold text-gray-500 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors">
            Voir plus (<?= count($settlements) - 5 ?> restants)
        </button>
        <?php endif; ?>
    </div>
    <?php elseif (!empty($expenses)): ?>
    <div class="card p-4 mb-4">
        <div class="flex items-center gap-3 p-3 bg-emerald-50 rounded-xl border border-emerald-100">
            <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm font-medium text-emerald-700">Tout est équilibré ! Aucun remboursement nécessaire.</p>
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
                <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="font-semibold text-gray-600 mb-1">Aucune dépense</p>
                <p class="text-sm text-gray-400">Ajoute la première dépense du projet</p>
            </div>
        </div>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($expenses as $expense): ?>
            <a href="/expenses/<?= $expense['id'] ?>" class="card p-4 block hover:shadow-md transition-shadow">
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
                    <svg class="w-5 h-5 text-gray-300 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- PDF Export -->
    <?php if (!empty($expenses)): ?>
    <div class="mb-8">
        <a href="/projects/<?= $project['id'] ?>/pdf" class="btn-secondary w-full py-4 text-base rounded-2xl flex items-center justify-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Télécharger le récap PDF
        </a>
    </div>
    <?php endif; ?>
</div>

<script>
// Toggle show all settlements
let allVisible = false;
function toggleAllSettlements() {
    allVisible = !allVisible;
    document.querySelectorAll('.hidden-settlement').forEach(el => {
        el.style.display = allVisible ? 'flex' : 'none';
    });
    const btn = document.getElementById('show-more-settlements');
    if (btn) btn.textContent = allVisible ? 'Voir moins' : 'Voir plus (<?= count($settlements) - 5 ?> restants)';
}

// Filter "Mes dûs" / "Mes dettes"
let activeFilter = null;
const currentUserId = <?= json_encode($user['id']) ?>;

function toggleFilter(type) {
    const duesBtn = document.getElementById('filter-my-dues');
    const debtsBtn = document.getElementById('filter-my-debts');
    const items = document.querySelectorAll('.settlement-item');
    const showMore = document.getElementById('show-more-settlements');

    if (activeFilter === type) {
        // Deactivate
        activeFilter = null;
        duesBtn.classList.remove('bg-emerald-500', 'text-white');
        duesBtn.classList.add('bg-gray-100', 'text-gray-500');
        debtsBtn.classList.remove('bg-red-500', 'text-white');
        debtsBtn.classList.add('bg-gray-100', 'text-gray-500');
        items.forEach((el, i) => {
            if (i < 5) {
                el.style.display = 'flex';
            } else {
                el.style.display = allVisible ? 'flex' : 'none';
                el.classList.add('hidden-settlement');
            }
        });
        if (showMore) showMore.style.display = 'block';
    } else {
        activeFilter = type;
        // Reset both buttons
        duesBtn.classList.remove('bg-emerald-500', 'text-white');
        duesBtn.classList.add('bg-gray-100', 'text-gray-500');
        debtsBtn.classList.remove('bg-red-500', 'text-white');
        debtsBtn.classList.add('bg-gray-100', 'text-gray-500');

        if (type === 'dues') {
            duesBtn.classList.remove('bg-gray-100', 'text-gray-500');
            duesBtn.classList.add('bg-emerald-500', 'text-white');
            items.forEach(el => {
                el.style.display = (el.dataset.to == currentUserId) ? 'flex' : 'none';
                el.classList.remove('hidden-settlement');
            });
        } else {
            debtsBtn.classList.remove('bg-gray-100', 'text-gray-500');
            debtsBtn.classList.add('bg-red-500', 'text-white');
            items.forEach(el => {
                el.style.display = (el.dataset.from == currentUserId) ? 'flex' : 'none';
                el.classList.remove('hidden-settlement');
            });
        }
        if (showMore) showMore.style.display = 'none';
    }
}

// Auto-refresh polling (every 30s)
(function() {
    const container = document.getElementById('project-container');
    if (!container) return;
    const projectId = container.dataset.projectId;
    let lastCount = <?= json_encode(count($expenses)) ?>;
    let lastAt = <?= json_encode(!empty($expenses) ? $expenses[0]['created_at'] : '') ?>;

    setInterval(async () => {
        try {
            const res = await fetch('/projects/' + projectId + '/check-updates');
            if (!res.ok) return;
            const data = await res.json();
            if (data.expense_count !== lastCount || (data.last_expense_at && data.last_expense_at !== lastAt)) {
                document.getElementById('update-banner').classList.remove('hidden');
            }
        } catch(e) {}
    }, 30000);
})();
</script>
