<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Bu Ais Resto &amp; Café</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-bu-ais.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF8F5] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-8">
            <div class="flex items-center gap-3.5 mb-6">
                <img src="{{ asset('images/logo-bu-ais.jpg') }}" alt="Logo Bu Ais" class="w-14 h-14 rounded-2xl object-contain bg-white border border-slate-100 shrink-0">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 leading-tight">Bu Ais Resto &amp; Café</h1>
                    <p class="text-xs text-slate-500">Sistem Manajemen Prasmanan &amp; Mini Café</p>
                </div>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username / Email</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Masukkan username atau email" required autofocus
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5D3A1A] focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5D3A1A] focus:outline-none">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#5D3A1A] focus:ring-[#5D3A1A]">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit" data-loading-text="Memeriksa..."
                        class="w-full rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white font-semibold py-2.5 text-sm transition-colors shadow-xs">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-[11px] text-slate-400">
                <div class="font-semibold text-slate-500 mb-1">Akun Demo (Sandi: <code class="text-slate-700">password</code>):</div>
                <div class="grid grid-cols-2 gap-1">
                    <span>• <code>owner</code> (Owner)</span>
                    <span>• <code>spv</code> (Supervisor)</span>
                    <span>• <code>kasir</code> (Kasir)</span>
                    <span>• <code>gudang</code> (Gudang)</span>
                    <span>• <code>pelayan</code> (Pelayan)</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
