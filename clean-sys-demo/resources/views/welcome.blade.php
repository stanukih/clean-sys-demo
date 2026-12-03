<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Puhtaaksi — Ammattitaitoista siivouspalvelua</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <header class="border-b border-zinc-200 bg-white/80 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/80">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
            <span class="text-lg font-semibold tracking-tight">Puhtaaksi</span>

            <nav class="flex items-center gap-3">
                @auth
                    <a href="{{ url('/dashboard') }}"
                       class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                        Ohjauspaneeli
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg px-3.5 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                        Kirjaudu sisään
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                            Rekisteröidy
                        </a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-6 py-20">
        <div class="max-w-2xl space-y-6">
            <span class="inline-flex items-center rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
                Kotisiivous · Muuttosiivous · Yrityssiivous
            </span>

            <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">
                Puhdas koti ilman turhaa vaivaa
            </h1>

            <p class="text-lg text-zinc-600 dark:text-zinc-400">
                Jätä siivouspyyntö minuutissa, saat selkeän hintatarjouksen suoraan järjestelmään ja seuraat työn etenemistä reaaliajassa.
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @if (Route::has('register'))
                    <a href="{{ route('register') }}"
                       class="rounded-lg border border-zinc-300 bg-white px-5 py-3 text-sm font-semibold text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                        Luo asiakastili ja tilaa siivous
                    </a>
                @endif

                <a href="{{ route('login') }}"
                   class="rounded-lg border border-zinc-300 bg-white px-5 py-3 text-sm font-semibold text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                    Kirjaudu sisään
                </a>
            </div>
        </div>

        <div class="mt-20 grid grid-cols-1 gap-6 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="font-semibold">1. Kuvaile tarve</h2>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                    Kerro kohteen koko ja toiveet — lähetät tilauksen muutamalla klikkauksella.
                </p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="font-semibold">2. Hyväksy tarjous</h2>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                    Esimies laskee hinnan ja aikataulun. Päätät itse, hyväksytkö tarjouksen.
                </p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="font-semibold">3. Nauti lopputuloksesta</h2>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                    Ammattitaitoiset suorittajat hoitavat työn sovitusti ja merkitsevät sen valmiiksi.
                </p>
            </div>
        </div>
    </main>
</body>
</html>