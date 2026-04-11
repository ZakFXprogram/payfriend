<!-- Create Project -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/dashboard" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Accueil
    </a>

    <div class="mb-6">
        <div class="w-14 h-14 bg-violet-50 rounded-2xl flex items-center justify-center mb-4">
            <svg class="w-7 h-7 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <h1 class="page-title">Nouveau projet</h1>
        <p class="text-gray-500 mt-1 text-sm">Crée un projet pour partager les dépenses</p>
    </div>

    <form method="POST" action="/projects/create" class="space-y-5">
        <div>
            <label class="label" for="name">Nom du projet</label>
            <input type="text" name="name" id="name" class="input"
                   placeholder="Ex: Voyage Espagne 🇪🇸" required maxlength="100" autofocus>
        </div>

        <div>
            <label class="label" for="description">Description <span class="text-gray-400 font-normal">(optionnel)</span></label>
            <textarea name="description" id="description" class="input" rows="2"
                      placeholder="Détails du projet…"></textarea>
        </div>

        <div>
            <label class="label" for="currency">Devise</label>
            <select name="currency" id="currency" class="input">
                <option value="EUR" selected>€ Euro</option>
                <option value="USD">$ Dollar US</option>
                <option value="GBP">£ Livre Sterling</option>
                <option value="CHF">CHF Franc Suisse</option>
            </select>
        </div>

        <!-- Member Selection -->
        <div>
            <label class="label">Ajouter des membres</label>
            <p class="text-xs text-gray-400 mb-3">Tu seras automatiquement ajouté comme admin</p>

            <?php if (empty($friends)): ?>
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-center">
                <p class="text-sm text-gray-500">Aucun ami pour l'instant</p>
                <a href="/friends/search" class="text-primary-500 text-sm font-semibold hover:underline">Ajouter des amis d'abord</a>
            </div>
            <?php else: ?>
            <div class="space-y-2 max-h-60 overflow-y-auto">
                <?php foreach ($friends as $friend): ?>
                <label class="card p-3 flex items-center gap-3 cursor-pointer hover:bg-gray-50 transition-colors">
                    <input type="checkbox" name="members[]" value="<?= $friend['id'] ?>"
                           class="w-5 h-5 rounded-lg border-gray-300 text-primary-500 focus:ring-primary-500">
                    <div class="avatar-sm" style="background-color: <?= $friend['avatar_color'] ?>">
                        <?= strtoupper(mb_substr($friend['username'], 0, 1)) ?>
                    </div>
                    <span class="font-medium text-sm text-gray-900"><?= htmlspecialchars($friend['username']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary w-full py-4 text-base rounded-2xl">
            Créer le projet
        </button>
    </form>
</div>
