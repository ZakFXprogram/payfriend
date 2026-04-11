<!-- Register Page -->
<div class="max-w-lg mx-auto px-6 pt-8">
    <!-- Back -->
    <a href="/" class="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-8 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Retour
    </a>

    <!-- Header -->
    <div class="mb-8">
        <div class="w-16 h-16 bg-indigo-50 rounded-2xl flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
        </div>
        <h1 class="page-title">Créer un compte</h1>
        <p class="text-gray-500 mt-2">Rejoins PayFriend et partage tes dépenses facilement</p>
    </div>

    <!-- Form -->
    <form method="POST" action="/register" class="space-y-5">
        <div>
            <label class="label" for="username">Pseudo</label>
            <input type="text" name="username" id="username" class="input"
                   placeholder="ton_pseudo" required minlength="3" maxlength="30"
                   pattern="[a-zA-Z0-9_]+" autocomplete="username" autofocus>
            <p class="text-xs text-gray-400 mt-1.5">3-30 caractères : lettres, chiffres, underscores</p>
        </div>

        <div>
            <label class="label" for="password">Mot de passe</label>
            <div class="relative">
                <input type="password" name="password" id="password" class="input pr-12"
                       placeholder="••••••••" required minlength="8" autocomplete="new-password">
                <button type="button" onclick="togglePassword('password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5 eye-off" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    <svg class="w-5 h-5 eye-on hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </button>
            </div>
            <p class="text-xs text-gray-400 mt-1.5">Minimum 8 caractères</p>
        </div>

        <div>
            <label class="label" for="password_confirm">Confirmer le mot de passe</label>
            <input type="password" name="password_confirm" id="password_confirm" class="input"
                   placeholder="••••••••" required minlength="8" autocomplete="new-password">
        </div>

        <!-- Security badge -->
        <div class="flex items-center gap-2 p-3 bg-green-50 rounded-xl border border-green-100">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            <p class="text-xs text-green-700">Mot de passe chiffré avec Argon2id — sécurité maximale 🔒</p>
        </div>

        <button type="submit" class="btn-primary w-full py-4 text-base rounded-2xl">
            Créer mon compte
        </button>
    </form>

    <p class="text-center text-sm text-gray-500 mt-6 mb-8">
        Déjà un compte ?
        <a href="/login" class="text-primary-500 font-semibold hover:underline">Se connecter</a>
    </p>
</div>

<script>
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.querySelector('.eye-off').classList.toggle('hidden', isPassword);
    btn.querySelector('.eye-on').classList.toggle('hidden', !isPassword);
}
</script>
