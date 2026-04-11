<!-- Landing Page -->
<div class="min-h-screen flex flex-col">
    <!-- Hero Section -->
    <div class="flex-1 bg-gradient-to-br from-slate-800 via-slate-900 to-gray-900 text-white relative overflow-hidden">
        <!-- Decorative circles -->
        <div class="absolute top-10 right-10 w-40 h-40 bg-primary-500/10 rounded-full blur-xl"></div>
        <div class="absolute bottom-20 left-5 w-60 h-60 bg-primary-500/5 rounded-full blur-2xl"></div>
        <div class="absolute top-1/2 right-0 w-32 h-32 bg-indigo-500/10 rounded-full blur-lg"></div>

        <div class="relative z-10 max-w-lg mx-auto px-6 pt-16 pb-10 flex flex-col min-h-screen">
            <!-- Logo -->
            <div class="flex items-center gap-3 mb-12">
                <div class="w-12 h-12 bg-primary-500/20 backdrop-blur-sm rounded-2xl flex items-center justify-center">
                    <svg class="w-7 h-7 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight">PayFriend</h1>
            </div>

            <!-- Main Content -->
            <div class="flex-1 flex flex-col justify-center">
                <h2 class="text-4xl font-extrabold leading-tight mb-4">
                    Partage tes<br>
                    <span class="text-primary-300">dépenses</span><br>
                    entre amis
                </h2>
                <p class="text-slate-400 text-lg mb-8 leading-relaxed">
                    En voyage, en coloc ou en soirée — PayFriend calcule automatiquement qui doit combien à qui. Fini les prises de tête !
                </p>

                <!-- Features -->
                <div class="space-y-4 mb-10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <span class="text-lg">👥</span>
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Ajoute tes amis</p>
                            <p class="text-primary-200 text-xs">Recherche et ajoute tes amis en un clic</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <span class="text-lg">📋</span>
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Crée des projets</p>
                            <p class="text-primary-200 text-xs">Un voyage, une soirée… chaque événement a son projet</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <span class="text-lg">⚡</span>
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Calcul automatique</p>
                            <p class="text-primary-200 text-xs">L'algo simplifie les dettes — moins de virements</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CTA Buttons -->
            <div class="space-y-3 pb-8">
                <a href="/register" class="btn w-full bg-primary-500 text-white font-bold text-base py-4 rounded-2xl shadow-lg hover:bg-primary-600">
                    Créer un compte
                </a>
                <a href="/login" class="btn w-full bg-white/10 backdrop-blur-sm text-white font-semibold text-base py-4 rounded-2xl border border-white/10 hover:bg-white/20">
                    Se connecter
                </a>
            </div>
        </div>
    </div>
</div>
