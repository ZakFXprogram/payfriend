<!-- Project Settings -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <a href="/projects/<?= $project['id'] ?>" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Retour au projet
    </a>

    <h1 class="page-title mb-6 flex items-center gap-2">
        <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Paramètres
    </h1>

    <!-- Members Management -->
    <div class="card p-4 mb-4">
        <h3 class="section-title">Membres du projet</h3>
        <div class="space-y-2">
            <?php foreach ($members as $m): ?>
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl">
                <div class="avatar-sm" style="background-color: <?= $m['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($m['username'], 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-sm text-gray-900 truncate"><?= htmlspecialchars($m['username']) ?></p>
                    <p class="text-xs <?= $m['is_admin'] ? 'text-primary-500 font-medium' : 'text-gray-400' ?>">
                        <?= $m['is_admin'] ? '👑 Admin' : 'Membre' ?>
                    </p>
                </div>
                <div class="flex gap-1">
                    <form method="POST" action="/projects/<?= $project['id'] ?>/toggle-admin/<?= $m['id'] ?>">
                        <button class="btn-ghost btn-sm text-xs" title="<?= $m['is_admin'] ? 'Retirer admin' : 'Promouvoir admin' ?>">
                            <?= $m['is_admin'] ? '👤' : '👑' ?>
                        </button>
                    </form>
                    <form method="POST" action="/projects/<?= $project['id'] ?>/remove-member/<?= $m['id'] ?>"
                          onsubmit="return confirm('Retirer ce membre du projet ?')">
                        <button class="btn-ghost btn-sm text-xs text-red-500 hover:bg-red-50">✕</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Member -->
    <?php if (!empty($availableFriends)): ?>
    <div class="card p-4 mb-4">
        <h3 class="section-title">Ajouter un membre</h3>
        <div class="space-y-2">
            <?php foreach ($availableFriends as $friend): ?>
            <form method="POST" action="/projects/<?= $project['id'] ?>/add-member" class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl">
                <input type="hidden" name="user_id" value="<?= $friend['id'] ?>">
                <div class="avatar-sm" style="background-color: <?= $friend['avatar_color'] ?>">
                    <?= strtoupper(mb_substr($friend['username'], 0, 1)) ?>
                </div>
                <span class="flex-1 font-medium text-sm text-gray-900 truncate"><?= htmlspecialchars($friend['username']) ?></span>
                <button class="btn-primary btn-sm">+ Ajouter</button>
            </form>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Danger Zone -->
    <div class="card p-4 border-red-200">
        <h3 class="section-title text-red-600">⚠️ Zone de danger</h3>
        <p class="text-sm text-gray-500 mb-4">Cette action est irréversible. Toutes les dépenses seront supprimées.</p>
        <form method="POST" action="/projects/<?= $project['id'] ?>/delete"
              onsubmit="return confirm('⚠️ Supprimer définitivement ce projet et toutes ses dépenses ?')">
            <button class="btn-danger w-full">Supprimer le projet</button>
        </form>
    </div>
</div>
