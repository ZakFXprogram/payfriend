<!-- Profile -->
<div class="max-w-lg mx-auto px-4 pt-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Mon profil</h1>
        <a href="/logout" class="flex items-center gap-2 text-sm text-gray-500 hover:text-red-500 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Déconnexion
        </a>
    </div>

    <form method="POST" action="/profile" enctype="multipart/form-data" class="space-y-6">
        <!-- Avatar Section -->
        <div class="card p-6">
            <div class="flex flex-col items-center">
                <div class="relative mb-4">
                    <?php if (!empty($profile['profile_photo'])): ?>
                    <div class="w-24 h-24 rounded-full overflow-hidden border-4 border-white shadow-lg">
                        <img src="<?= htmlspecialchars($profile['profile_photo']) ?>" alt="Photo de profil" class="w-full h-full object-cover" id="avatar-preview">
                    </div>
                    <?php else: ?>
                    <div class="w-24 h-24 rounded-full flex items-center justify-center text-white text-3xl font-bold border-4 border-white shadow-lg" style="background-color: <?= $profile['avatar_color'] ?>" id="avatar-placeholder">
                        <?= strtoupper(mb_substr($profile['username'], 0, 1)) ?>
                    </div>
                    <img src="" alt="" class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg hidden" id="avatar-preview">
                    <?php endif; ?>
                    <label for="profile_photo" class="absolute -bottom-1 -right-1 w-8 h-8 bg-primary-500 rounded-full flex items-center justify-center cursor-pointer hover:bg-primary-600 transition-colors shadow-md">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </label>
                    <input type="file" name="profile_photo" id="profile_photo" accept="image/jpeg,image/png,image/webp" class="hidden"
                        onchange="previewPhoto(this)">
                </div>
                <p class="text-xs text-gray-400">JPEG, PNG ou WebP · Max 2 Mo</p>
            </div>
        </div>

        <!-- Info Section -->
        <div class="card p-5 space-y-4">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Informations
            </h3>

            <div>
                <label class="label" for="username">Pseudo</label>
                <input type="text" name="username" id="username" class="input"
                       value="<?= htmlspecialchars($profile['username']) ?>"
                       required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+">
                <p class="text-xs text-gray-400 mt-1">3-30 caractères : lettres, chiffres, underscores</p>
            </div>

            <div>
                <label class="label" for="birthdate">Date de naissance</label>
                <input type="date" name="birthdate" id="birthdate" class="input"
                       value="<?= htmlspecialchars($profile['birthdate'] ?? '') ?>"
                       max="<?= date('Y-m-d') ?>">
                <?php if (!empty($profile['birthdate'])): ?>
                <?php
                    $birth = new DateTime($profile['birthdate']);
                    $now = new DateTime();
                    $age = $now->diff($birth)->y;
                ?>
                <p class="text-sm text-gray-500 mt-1.5 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 15.546c-.523 0-1.046.151-1.5.454a2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0A1.5 1.5 0 003 15.546V12a9 9 0 0118 0v3.546zM12 4v1m-4.5 2.5L8 7m8.5.5L16 7"/></svg>
                    <span><?= $age ?> ans</span>
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Account Info -->
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider flex items-center gap-2 mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Compte
            </h3>
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl">
                <div class="w-10 h-10 bg-primary-100 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Membre depuis</p>
                    <p class="text-sm font-medium text-gray-700"><?= date('d/m/Y', strtotime($profile['created_at'])) ?></p>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-primary w-full py-4 text-base rounded-2xl">
            Enregistrer les modifications
        </button>
    </form>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Show preview
            let preview = document.getElementById('avatar-preview');
            if (preview) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            }
            let placeholder = document.getElementById('avatar-placeholder');
            if (placeholder) {
                placeholder.classList.add('hidden');
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
