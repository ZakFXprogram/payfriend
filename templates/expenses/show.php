<!-- Expense Detail -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/projects/<?= $project['id'] ?>" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        <?= htmlspecialchars($project['name']) ?>
    </a>

    <div class="card p-5 mb-4">
        <div class="flex items-start justify-between mb-4">
            <div>
                <h1 class="text-xl font-extrabold text-gray-900"><?= htmlspecialchars($expense['title']) ?></h1>
                <p class="text-sm text-gray-500 mt-1">
                    Ajoutée le <?= date('d/m/Y à H:i', strtotime($expense['created_at'])) ?>
                </p>
            </div>
            <div class="text-right">
                <p class="text-2xl font-extrabold text-primary-600"><?= number_format($expense['amount'], 2, ',', ' ') ?> €</p>
            </div>
        </div>

        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl mb-4">
            <div class="avatar-sm" style="background-color: <?= $expense['paid_by_color'] ?>">
                <?= strtoupper(mb_substr($expense['paid_by_name'], 0, 1)) ?>
            </div>
            <div>
                <p class="text-xs text-gray-500">Payé par</p>
                <p class="font-semibold text-gray-900"><?= htmlspecialchars($expense['paid_by_name']) ?></p>
            </div>
        </div>

        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">Répartition</h3>
        <div class="space-y-2">
            <?php foreach ($splits as $split): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <div class="flex items-center gap-3">
                    <div class="avatar-sm" style="background-color: <?= $split['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($split['username'], 0, 1)) ?>
                    </div>
                    <span class="font-medium text-sm"><?= htmlspecialchars($split['username']) ?></span>
                </div>
                <span class="font-bold text-gray-900"><?= number_format($split['amount'], 2, ',', ' ') ?> €</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($canEdit): ?>
    <div class="flex gap-3">
        <a href="/expenses/<?= $expense['id'] ?>/edit" class="btn-primary flex-1 text-center py-3 rounded-2xl">
            ✏️ Modifier
        </a>
        <form method="POST" action="/expenses/<?= $expense['id'] ?>/delete" class="flex-1"
              onsubmit="return confirm('Supprimer cette dépense ?')">
            <button type="submit" class="btn-danger w-full py-3 rounded-2xl">
                🗑️ Supprimer
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>
