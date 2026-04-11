<!-- Add Expense -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/projects/<?= $project['id'] ?>" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        <?= htmlspecialchars($project['name']) ?>
    </a>

    <div class="mb-6">
        <div class="w-14 h-14 bg-emerald-50 rounded-2xl flex items-center justify-center mb-4">
            <svg class="w-7 h-7 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h1 class="page-title">Nouvelle dépense</h1>
        <p class="text-gray-500 mt-1 text-sm">Projet : <?= htmlspecialchars($project['name']) ?></p>
    </div>

    <form method="POST" action="/projects/<?= $project['id'] ?>/expenses/add" class="space-y-5">
        <div>
            <label class="label" for="title">Titre de la dépense</label>
            <input type="text" name="title" id="title" class="input"
                   placeholder="Ex: Essence ⛽" required autofocus>
        </div>

        <div>
            <label class="label" for="amount">Montant (<?= $project['currency'] ?>)</label>
            <div class="relative">
                <input type="number" name="amount" id="amount" class="input pl-10"
                       placeholder="0.00" step="0.01" min="0.01" required>
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-medium">€</span>
            </div>
        </div>

        <div>
            <label class="label" for="paid_by">Payé par</label>
            <select name="paid_by" id="paid_by" class="input">
                <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>" <?= $m['id'] == $user['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['username']) ?> <?= $m['id'] == $user['id'] ? '(moi)' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="label">Répartir entre</label>
            <p class="text-xs text-gray-400 mb-3">Par défaut : réparti entre tous les membres</p>
            <div class="space-y-2">
                <?php foreach ($members as $m): ?>
                <label class="card p-3 flex items-center gap-3 cursor-pointer hover:bg-gray-50 transition-colors">
                    <input type="checkbox" name="split_among[]" value="<?= $m['id'] ?>" checked
                           class="w-5 h-5 rounded-lg border-gray-300 text-primary-500 focus:ring-primary-500">
                    <div class="avatar-sm" style="background-color: <?= $m['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($m['username'], 0, 1)) ?>
                    </div>
                    <span class="font-medium text-sm text-gray-900">
                        <?= htmlspecialchars($m['username']) ?>
                        <?= $m['id'] == $user['id'] ? '(moi)' : '' ?>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Preview -->
        <div id="split-preview" class="p-4 bg-emerald-50 rounded-xl border border-emerald-100">
            <p class="text-sm text-emerald-700">
                <span class="font-semibold">Aperçu :</span>
                La dépense sera divisée entre <span id="preview-count"><?= count($members) ?></span> personne(s)
                → <span id="preview-amount" class="font-bold">0,00 €</span> chacun
            </p>
        </div>

        <button type="submit" class="btn-primary w-full py-4 text-base rounded-2xl">
            Ajouter la dépense
        </button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const amountInput = document.getElementById('amount');
    const checkboxes = document.querySelectorAll('input[name="split_among[]"]');
    const previewCount = document.getElementById('preview-count');
    const previewAmount = document.getElementById('preview-amount');

    function updatePreview() {
        const amount = parseFloat(amountInput.value) || 0;
        const checked = document.querySelectorAll('input[name="split_among[]"]:checked').length;
        previewCount.textContent = checked;
        const perPerson = checked > 0 ? (amount / checked) : 0;
        previewAmount.textContent = perPerson.toFixed(2).replace('.', ',') + ' €';
    }

    amountInput.addEventListener('input', updatePreview);
    checkboxes.forEach(cb => cb.addEventListener('change', updatePreview));
    updatePreview();
});
</script>
