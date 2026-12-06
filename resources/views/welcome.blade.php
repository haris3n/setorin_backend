<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — Setor.in | Bank Sampah Rumah Hijau</title>

    <!-- Favicons -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#143826">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        forest: {
                            800: '#1D4732',
                            900: '#143826',
                            950: '#0E281B',
                        }
                    }
                }
            }
        }
<<<<<<< HEAD

        .portal-card {
            background: #f9fdecff;
            border: 1px solid var(--slate-200);
            border-radius: 16px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .05);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .portal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0, 0, 0, .1);
        }

        .portal-card-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            flex-shrink: 0;
        }

        .portal-card-icon svg {
            width: 26px;
            height: 26px;
        }

        .portal-card-icon--admin {
            background: var(--green-100);
            color: var(--green-700);
        }

        .portal-card-icon--petugas {
            background: #e0f2fe;
            color: #0369a1;
        }

        .portal-card h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--slate-900);
            margin-bottom: 8px;
        }

        .portal-card p {
            font-size: 0.875rem;
            color: var(--slate-500);
            flex: 1;
            margin-bottom: 18px;
        }

        .portal-tag {
            display: inline-block;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 4px 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            width: fit-content;
        }

        .portal-tag--admin {
            background: var(--amber-100);
            color: var(--amber-800);
            border: 1px solid #fcd34d;
        }

        .portal-tag--petugas {
            background: var(--green-100);
            color: var(--green-800);
            border: 1px solid var(--green-200);
        }

        .btn {
            display: block;
            width: 100%;
            text-align: center;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 13px 20px;
            border-radius: 10px;
            text-decoration: none;
            transition: background .15s, color .15s, border-color .15s;
        }

        .btn-primary {
            background: var(--green-600);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--green-700);
        }

        .btn-outline {
            background: #fff;
            color: var(--green-700);
            border: 2px solid var(--green-600);
        }

        .btn-outline:hover {
            background: var(--green-50);
        }

        /* ── Info strip ── */
        .info-strip {
            background: #fff;
            border-top: 1px solid var(--slate-200);
            border-bottom: 1px solid var(--slate-200);
        }

        .info-strip-inner {
            max-width: 1100px;
            margin: 0 auto;
            padding: 28px 24px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
            text-align: center;
        }

        @media (min-width: 768px) {
            .info-strip-inner {
                grid-template-columns: repeat(3, 1fr);
                gap: 0;
            }

            .info-item+.info-item {
                border-left: 1px solid var(--slate-200);
            }
        }

        .info-item-icon {
            width: 40px;
            height: 40px;
            margin: 0 auto 10px;
            background: var(--green-100);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--green-700);
        }

        .info-item-icon svg {
            width: 20px;
            height: 20px;
        }

        .info-item h3 {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--slate-800);
            margin-bottom: 4px;
        }

        .info-item p {
            font-size: 0.8125rem;
            color: var(--slate-500);
        }

        /* ── Footer ── */
        .footer {
            background: var(--slate-900);
            color: var(--slate-400);
            margin-top: auto;
        }

        .footer-inner {
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            font-size: 0.8125rem;
        }

        @media (min-width: 640px) {
            .footer-inner {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
        }

        .footer-brand {
            color: #fff;
            font-weight: 700;
            font-size: 0.9375rem;
        }

        .footer-brand span {
            color: var(--green-500);
        }

        .footer-credit {
            text-align: left;
        }

        @media (min-width: 640px) {
            .footer-credit {
                text-align: right;
            }
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .anim {
            animation: fadeUp .45s ease-out both;
        }

        .anim-d1 {
            animation-delay: .08s;
        }

        .anim-d2 {
            animation-delay: .16s;
        }

        .anim-d3 {
            animation-delay: .24s;
        }
    </style>
=======
    </script>
>>>>>>> a4717a66a423a29f95106c02749914b7d190f680
</head>
<body class="min-h-screen md:h-screen md:overflow-hidden bg-[#143826] text-slate-800 antialiased flex flex-col md:flex-row">

    <!-- SISI KIRI (38% di Desktop): Putih Bersih, Logo, Quotes Rumah Hijau & Tanaman Pot -->
    <aside class="hidden md:flex md:w-[38%] h-screen bg-white flex-col justify-between relative overflow-hidden px-10 lg:px-14 pt-10 pb-0 shrink-0">

        <!-- Logo Atas -->
        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Rumah Hijau" class="h-10 w-10 object-contain">
                <span class="flex flex-col">
                    <span class="text-lg font-extrabold leading-tight text-slate-800">Rumah Hijau</span>
                    <span class="text-[9px] font-bold tracking-wider text-slate-500">BANK SAMPAH DIGITAL</span>
                </span>
            </a>
            <span class="text-xs font-semibold text-slate-400">Dinas Lingkungan Hidup</span>
        </div>

        <!-- Konten Quotes di Tengah -->
        <div class="relative z-10 max-w-sm w-full my-auto">
            <span class="inline-block text-xs font-bold uppercase tracking-widest text-emerald-700 mb-2">
                Bank Sampah Rumah Hijau
            </span>

            <h1 class="text-3xl lg:text-4xl font-extrabold text-[#143826] tracking-tight leading-tight mb-4">
                Selamat Datang!
            </h1>

            <blockquote class="border-l-4 border-[#1D4732] pl-4 py-1 space-y-2">
                <p class="text-sm lg:text-base font-medium text-slate-700 leading-relaxed italic">
                    “Dari langkah kecil memilah sampah di rumah, kita menabung harapan untuk bumi yang lebih bersih, lestari, dan bernilai bagi masa depan.”
                </p>
                <footer class="text-xs font-semibold text-slate-400 not-italic">
                    — Gerakan Bank Sampah Rumah Hijau
                </footer>
            </blockquote>
        </div>

        <!-- Dekorasi Tanaman Pot di Kiri Bawah -->
        <div class="relative z-10 -ml-4 w-40 lg:w-48 pointer-events-none select-none">
            <svg viewBox="0 0 220 210" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto drop-shadow-sm" aria-hidden="true">
                <path d="M108 135C108 112 96 92 78 76" stroke="#1E4D36" stroke-width="4" stroke-linecap="round"/>
                <path d="M110 135C110 105 112 78 116 54" stroke="#183F2C" stroke-width="4.5" stroke-linecap="round"/>
                <path d="M112 135C115 112 130 92 150 78" stroke="#1E4D36" stroke-width="4" stroke-linecap="round"/>
                <path d="M106 135C95 120 76 112 56 112" stroke="#255C41" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M114 135C126 120 146 114 166 115" stroke="#255C41" stroke-width="3.5" stroke-linecap="round"/>

                <path d="M78 76C58 58 34 62 28 80C22 98 44 114 68 102C77 97 82 86 78 76Z" fill="#235A3E"/>
                <path d="M76 78C60 76 46 80 34 86" stroke="#3B7A57" stroke-width="1.5" stroke-linecap="round"/>

                <path d="M116 54C102 30 116 12 134 16C152 20 156 46 136 60C128 65 120 62 116 54Z" fill="#1B4831"/>
                <path d="M118 52C122 38 128 28 134 20" stroke="#357350" stroke-width="1.5" stroke-linecap="round"/>

                <path d="M150 78C170 60 194 66 198 84C202 102 178 116 156 102C148 97 144 86 150 78Z" fill="#2A6B4A"/>
                <path d="M152 80C166 78 180 82 192 88" stroke="#478F6A" stroke-width="1.5" stroke-linecap="round"/>

                <path d="M56 112C36 104 18 114 20 128C22 142 44 146 60 132C66 126 64 116 56 112Z" fill="#2E7350"/>
                <path d="M166 115C186 108 202 118 198 132C194 146 172 148 158 134C152 128 156 119 166 115Z" fill="#1F5238"/>

                <path d="M74 136H146L137 204C136.5 207.5 133.5 210 130 210H90C86.5 210 83.5 207.5 83 204L74 136Z" fill="#8C6D53"/>
                <rect x="70" y="130" width="80" height="10" rx="4" fill="#9E7E63"/>
                <path d="M75 140H145L144 145H76L75 140Z" fill="#6E533D" fill-opacity="0.45"/>
            </svg>
        </div>
    </aside>

    <!-- SISI KANAN (62% di Desktop): Background Hijau Tua + Sulur Daun + Satu Kartu Login Admin -->
    <main class="w-full md:w-[62%] min-h-screen md:h-screen bg-[#143826] flex flex-col items-center justify-center p-6 sm:p-10 relative overflow-hidden">

        <!-- Dekorasi Sulur Dedaunan Hijau di Sisi Kanan -->
        <div class="pointer-events-none absolute -top-6 right-0 sm:right-4 w-64 sm:w-80 h-full opacity-90 select-none">
            <svg viewBox="0 0 320 680" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full object-cover" aria-hidden="true">
                <defs>
                    <linearGradient id="leafGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#4ADE80"/>
                        <stop offset="100%" stop-color="#15803D"/>
                    </linearGradient>
                    <linearGradient id="leafGrad2" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#86EFAC"/>
                        <stop offset="100%" stop-color="#166534"/>
                    </linearGradient>
                </defs>

                <path d="M135 -10C125 85 165 160 225 235C275 298 295 395 270 520C258 575 245 620 242 665" stroke="#1E5638" stroke-width="3" stroke-linecap="round"/>

                <g transform="translate(115, 35) rotate(28)">
                    <path d="M0 0C-32 32 -34 82 0 116C34 82 32 32 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.88"/>
                    <path d="M0 6V110" stroke="#A7F3D0" stroke-opacity="0.5" stroke-width="1.5"/>
                </g>
                <g transform="translate(155, 110) rotate(-32)">
                    <path d="M0 0C-22 22 -24 58 0 82C24 58 22 22 0 0Z" fill="url(#leafGrad2)" fill-opacity="0.85"/>
                    <path d="M0 4V76" stroke="#DCFCE7" stroke-opacity="0.45" stroke-width="1.2"/>
                </g>
                <g transform="translate(168, 165) rotate(36)">
                    <path d="M0 0C-26 26 -28 68 0 96C28 68 26 26 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.75"/>
                </g>
                <g transform="translate(222, 195) rotate(-38)">
                    <path d="M0 0C-24 24 -26 62 0 88C26 62 24 24 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.9"/>
                    <path d="M0 4V82" stroke="#BBF7D0" stroke-opacity="0.5" stroke-width="1.2"/>
                </g>
                <g transform="translate(230, 265) rotate(32)">
                    <path d="M0 0C-22 22 -24 56 0 80C24 56 22 22 0 0Z" fill="url(#leafGrad2)" fill-opacity="0.85"/>
                </g>
                <g transform="translate(275, 295) rotate(-25)">
                    <path d="M0 0C-25 25 -27 65 0 92C27 65 25 25 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.92"/>
                    <path d="M0 5V86" stroke="#BBF7D0" stroke-opacity="0.5" stroke-width="1.2"/>
                </g>
                <g transform="translate(262, 390) rotate(25)">
                    <path d="M0 0C-15 15 -16 38 0 54C16 38 15 15 0 0Z" fill="url(#leafGrad2)" fill-opacity="0.85"/>
                </g>
                <g transform="translate(285, 445) rotate(-28)">
                    <path d="M0 0C-14 14 -15 36 0 50C15 36 14 14 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.85"/>
                </g>
                <g transform="translate(255, 495) rotate(22)">
                    <path d="M0 0C-12 12 -13 30 0 42C13 30 12 12 0 0Z" fill="url(#leafGrad2)" fill-opacity="0.8"/>
                </g>
                <g transform="translate(252, 560) rotate(12)">
                    <path d="M0 0C-20 20 -22 52 0 74C22 52 20 20 0 0Z" fill="url(#leafGrad1)" fill-opacity="0.9"/>
                    <path d="M0 4V68" stroke="#BBF7D0" stroke-opacity="0.5" stroke-width="1.2"/>
                </g>
            </svg>
        </div>

        <!-- Header Ringkas Khusus Layar Mobile -->
        <div class="flex md:hidden items-center justify-center gap-3 mb-6 relative z-10 text-white">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Rumah Hijau" class="h-10 w-10 rounded bg-white object-contain">
            <span class="flex flex-col">
                <span class="text-lg font-extrabold leading-tight">Rumah Hijau</span>
                <span class="text-[9px] font-bold tracking-wider text-emerald-100">BANK SAMPAH DIGITAL</span>
            </span>
        </div>

        <!-- Kartu Login Glassmorphism Tunggal -->
        <div class="relative z-10 w-full max-w-[460px] rounded-[28px] bg-white/[0.16] backdrop-blur-md border border-white/20 shadow-2xl px-7 sm:px-10 py-9 sm:py-10">

            <!-- Judul Kartu -->
            <div class="text-center mb-7">
                <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                    Login Administrator
                </h2>
                <p class="text-xs sm:text-sm text-emerald-100/80 mt-1">
                    Masuk ke panel kendali Bank Sampah Rumah Hijau
                </p>
            </div>

            <!-- Form Login Laravel -->
            <form method="POST" action="{{ url('/login') }}" autocomplete="off" class="space-y-5">
                @csrf

                <!-- Input Email -->
                <div>
                    <label for="email" class="block text-xs sm:text-sm font-medium text-emerald-50 mb-2 pl-2">
                        Alamat Email
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="off"
                        placeholder="Masukkan alamat email"
                        class="w-full px-5 py-3.5 rounded-full bg-white text-slate-800 placeholder-slate-400 text-sm sm:text-base font-medium shadow-sm border-2 border-transparent focus:border-emerald-300 outline-none transition"
                    >
                    @error('email')
                        <p class="mt-2 px-2 text-sm text-red-200" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Input Kata Sandi -->
                <div>
                    <label for="password" class="block text-xs sm:text-sm font-medium text-emerald-50 mb-2 pl-2">
                        Kata Sandi
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            value=""
                            required
                            autocomplete="new-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full px-5 py-3.5 pr-12 rounded-full bg-white text-slate-800 placeholder-slate-400 text-sm sm:text-base font-medium shadow-sm border-2 border-transparent focus:border-emerald-300 outline-none transition"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute inset-y-0 right-0 pr-5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer transition"
                        >
                            <svg id="eyeOpenIcon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="eyeClosedIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-2 px-2 text-sm text-red-200" role="alert">{{ $message }}</p>
                    @enderror

                    <!-- Opsi Ingat Saya & Lupa Kata Sandi -->
                    <div class="flex items-center justify-between mt-3 px-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                class="w-4 h-4 rounded border-white/40 accent-emerald-600 cursor-pointer"
                            >
                            <span class="text-xs text-emerald-50/90">Ingat saya</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-emerald-200 hover:text-white underline underline-offset-2 transition">
                                Lupa kata sandi?
                            </a>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="captcha_answer" class="block text-xs sm:text-sm font-medium text-emerald-50 mb-2 pl-2">
                        Verifikasi keamanan: {{ $captchaFirstNumber }} + {{ $captchaSecondNumber }} = ?
                    </label>
                    <input
                        type="number"
                        id="captcha_answer"
                        name="captcha_answer"
                        inputmode="numeric"
                        min="0"
                        step="1"
                        required
                        autocomplete="off"
                        placeholder="Masukkan hasil penjumlahan"
                        class="w-full px-5 py-3.5 rounded-full bg-white text-slate-800 placeholder-slate-400 text-sm sm:text-base font-medium shadow-sm border-2 border-transparent focus:border-emerald-300 outline-none transition"
                    >
                    @error('captcha_answer')
                        <p class="mt-2 px-2 text-sm text-red-200" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tombol Masuk -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full py-3.5 px-6 rounded-full bg-[#0E281B] hover:bg-[#091B12] active:scale-[0.99] text-white font-bold text-sm sm:text-base shadow-lg shadow-black/25 transition cursor-pointer"
                    >
                        Masuk sebagai Admin
                    </button>
                </div>
            </form>

            <!-- Catatan Bawah Kartu -->
            <p class="mt-6 text-center text-xs text-emerald-100/75">
                Akses khusus <span class="font-bold text-white">Administrator Rumah Hijau</span>
            </p>
        </div>

        <!-- Footer Ringkas di Bawah Panel Hijau -->
        <footer class="mt-8 md:mt-0 md:absolute md:bottom-4 md:inset-x-0 text-center text-[11px] text-emerald-100/50 z-10 px-4">
            &copy; 2026 Setor.in &middot; Bank Sampah Rumah Hijau
        </footer>
    </main>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpenIcon');
            const eyeClosed = document.getElementById('eyeClosedIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            } else {
                passwordInput.type = 'password';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            }
        }
    </script>
</body>
</html>