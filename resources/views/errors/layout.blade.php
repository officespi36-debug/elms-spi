{{-- Everything is in this file on purpose: it must still open when the database or the build is down. --}}
@php
    $get = request()->isMethod('GET');
    $path = '/'.ltrim(request()->getRequestUri(), '/\\');
    // A page that only takes a sent form cannot be opened again by its address: back to where the form was.
    $from = (string) request()->headers->get('referer');
    $back = $from !== '' && parse_url($from, PHP_URL_HOST) === request()->getHost() ? '/'.ltrim(parse_url($from, PHP_URL_PATH) ?: '', '/\\') : '/';
    // A sign-in answer from Google or Telegram works once only, so that one starts again.
    $again = request()->is('auth/*') ? '/login' : ($get ? $path : $back);
    $auto = ($auto ?? false) && $get && ! request()->is('auth/*');
@endphp
<!DOCTYPE html>
<html lang="km" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $kh }} | E-LMS</title>
    <link rel="icon" href="/favicon.png?v=2">
    <script>
        // The same language and theme as the rest of the site, before the first paint.
        (function (root) {
            var kept = function (key) { try { return localStorage.getItem(key) } catch (e) { return null } };
            var theme = kept('theme');
            root.classList.toggle('dark', theme ? theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches);
            root.lang = kept('elms_lang') === 'en' ? 'en' : 'km';
        })(document.documentElement);
    </script>
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500&family=Work+Sans:wght@400;500&display=swap">
    <style>
        :root { color-scheme: light; --page: #f8f7f4; --panel: #fff; --raised: #e6e3dc; --line: #e3e0d9; --strong: #bdb8ad; --ink: #17181b; --soft: #5d5f66; --go: #c8431a; --hover: #a83510; }
        :root.dark { color-scheme: dark; --page: #0f1013; --panel: #181b21; --raised: #252932; --line: #2a2e37; --strong: #4b4f57; --ink: #f4f3f1; --soft: #a4a7ae; --go: #d13c17; --hover: #b93310; }
        * { box-sizing: border-box; }
        html[lang=km] [lang=en], html[lang=en] [lang=km]:not(html) { display: none; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--page); color: var(--ink); font-family: 'Work Sans', 'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS Siemreap', 'Leelawadee UI', system-ui, sans-serif; line-height: 1.8; }
        header { display: flex; align-items: center; justify-content: space-between; width: 100%; max-width: 1100px; margin: 0 auto; padding: 20px 24px; }
        .languages { display: flex; gap: 4px; padding: 4px; border: 1px solid var(--line); border-radius: 99px; background: var(--panel); }
        .languages button { display: flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px 0 10px; border: 0; border-radius: 99px; background: none; color: var(--soft); font: inherit; font-size: 14px; cursor: pointer; }
        .languages img { width: 20px; height: 20px; border-radius: 50%; object-fit: cover; }
        html[lang=km] [data-lang=km], html[lang=en] [data-lang=en] { background: var(--raised); color: var(--ink); }
        main { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; max-width: 620px; margin: 0 auto; padding: 8px 20px 64px; text-align: center; }
        .scene { width: 100%; max-width: 440px; height: auto; overflow: visible; }
        h1 { margin: 20px 0 0; font-size: clamp(24px, 5vw, 30px); font-weight: 500; line-height: 1.6; text-wrap: balance; }
        p { margin: 4px 0 0; font-size: 16px; color: var(--soft); text-wrap: balance; }
        nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; width: 100%; margin-top: 30px; }
        nav a { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 48px; min-width: 200px; padding: 0 26px; border: 1px solid var(--strong); border-radius: 99px; color: var(--ink); font-size: 15px; font-weight: 500; text-decoration: none; }
        nav a:hover { background: var(--raised); }
        nav a:first-child { background: var(--go); border-color: var(--go); color: #fff; }
        nav a:first-child:hover { background: var(--hover); border-color: var(--hover); }
        nav svg { width: 20px; height: 20px; flex: none; }
        a:focus-visible, button:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
        .listen { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; margin-top: 14px; padding: 0 16px; border: 0; border-radius: 99px; background: none; color: var(--soft); font: inherit; font-size: 14px; cursor: pointer; }
        .listen:hover { background: var(--raised); color: var(--ink); }
        .listen svg { width: 20px; height: 20px; }
        .auto { min-height: 29px; margin-top: 18px; font-size: 14px; }
        small { margin-top: 14px; font-size: 13px; color: var(--soft); }
        @media (max-width: 480px) { header { padding: 16px; } nav a { width: 100%; } }

        /* Small and slow, and the only moving thing here: shown also where system animations are off, as elsewhere on the site. */
        .walk { animation: walk 6s ease-in-out infinite; }
        .hop { animation: hop 6s ease-in-out infinite; }
        .eyes { transform-box: fill-box; transform-origin: center; animation: look 6s ease-in-out infinite; }
        .talk { display: none; transform-box: fill-box; transform-origin: center; animation: talk .26s ease-in-out infinite alternate; }
        .talking .talk { display: inline; }
        .talking .mouth { display: none; }
        @keyframes talk { from { transform: scale(.75, .25); } }
        .still .walk, .still .hop { animation: none; }
        .mended .walk, .mended .hop, .mended .eyes { animation: none; }
        .gap-mended { opacity: 0; }
        .mended .gap-mended { opacity: 1; }
        .mended .gap { opacity: 0; }
        @keyframes walk { 0%, 12% { transform: none; } 22%, 30% { transform: translate(52px, 38px); } 40%, 62% { transform: translate(98px, 52px); } 72%, 80% { transform: translate(52px, 38px); } 90%, 100% { transform: none; } }
        @keyframes hop { 0%, 12%, 22%, 30%, 40%, 62%, 72%, 80%, 90%, 100% { transform: none; } 17%, 35%, 76%, 85% { transform: translateY(-16px); } }
        @keyframes look { 0%, 44%, 60%, 100% { transform: none; } 48%, 56% { transform: translateX(4px); } }
    </style>
</head>
<body>
    <header>
        <img src="/images/elms-logo.svg" alt="E-LMS" width="52" height="52">
        <div class="languages" role="group" aria-label="ភាសា / Language">
            <button type="button" data-lang="km"><img src="/images/flags/km.svg" alt="">ខ្មែរ</button>
            <button type="button" data-lang="en"><img src="/images/flags/en.svg" alt="">English</button>
        </div>
    </header>
    <main>
        {{-- The E-LMS robot on a road that is broken before the page asked for. --}}
        <svg class="scene{{ ($auto || ($retry ?? false)) ? '' : ' still' }}" id="scene" viewBox="0 0 440 214" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="shell" x1="20" y1="14" x2="76" y2="104" gradientUnits="userSpaceOnUse"><stop stop-color="#B79BFF"/><stop offset=".5" stop-color="#7C7CFF"/><stop offset="1" stop-color="#3E7BFA"/></linearGradient>
                <linearGradient id="pad" x1="0" y1="32" x2="0" y2="56" gradientUnits="userSpaceOnUse"><stop stop-color="#5B5BEA"/><stop offset="1" stop-color="#2F62DB"/></linearGradient>
                <linearGradient id="visor" x1="48" y1="27" x2="48" y2="62" gradientUnits="userSpaceOnUse"><stop stop-color="#232A52"/><stop offset="1" stop-color="#0E1230"/></linearGradient>
                <linearGradient id="eye" x1="0" y1="36" x2="0" y2="50" gradientUnits="userSpaceOnUse"><stop stop-color="#B8FFF3"/><stop offset="1" stop-color="#3FE0D0"/></linearGradient>
                <linearGradient id="lamp" x1="43" y1="1" x2="54" y2="13" gradientUnits="userSpaceOnUse"><stop stop-color="#FFC94D"/><stop offset="1" stop-color="#F2562B"/></linearGradient>
            </defs>
            <g stroke-linecap="round">
                <path d="M70 146C130 146 130 176 176 178" stroke="var(--raised)" stroke-width="14"/>
                <path d="M70 146C130 146 130 176 176 178" stroke="#9a78ff" stroke-width="4"/>
                <path d="M248 174C300 168 300 146 370 146" stroke="var(--raised)" stroke-width="14"/>
                <path d="M248 174C300 168 300 146 370 146" stroke="var(--strong)" stroke-width="2" stroke-dasharray="2 11"/>
                <path class="gap" d="M198 171l6 5-6 6 6 5M226 166l-6 6 6 5-6 6" stroke="var(--strong)" stroke-width="3" stroke-linejoin="round"/>
                <path class="gap-mended" d="M70 146C130 146 130 176 176 178C210 180 220 177 248 174C300 168 300 146 370 146" stroke="#22a455" stroke-width="4"/>
            </g>
            <circle cx="70" cy="146" r="42" fill="var(--panel)" stroke="var(--strong)" stroke-width="2"/>
            <image href="/images/duo/home.svg" x="48" y="125" width="44" height="44"/>
            <circle cx="370" cy="146" r="48" fill="var(--panel)" stroke="{{ $ring ?? '#e0673f' }}" stroke-width="3"/>
            <image href="/images/duo/{{ $icon }}.svg" x="342" y="118" width="56" height="56"/>
            <g class="walk"><g class="hop"><g transform="translate(31 16) scale(.82)">
                <path d="M48 11v9" stroke="#8E8BFF" stroke-width="4" stroke-linecap="round"/><circle cx="48" cy="7" r="5.6" fill="url(#lamp)"/><circle cx="46.2" cy="5" r="1.6" fill="#fff" opacity=".85"/>
                <path d="M22 80c-5 1-8 5-8 10.500a4 4 0 0 0 8 0Z" fill="url(#pad)"/><path d="M74 80c5 1 8 5 8 10.500a4 4 0 0 1-8 0Z" fill="url(#pad)"/>
                <path d="M28 76h40a5 5 0 0 1 5 5v7c0 9-7 16-16 16H39c-9 0-16-7-16-16v-7a5 5 0 0 1 5-5Z" fill="url(#shell)"/><rect x="36" y="83" width="24" height="12" rx="6" fill="#fff" opacity=".2"/><circle cx="43" cy="89" r="2.400" fill="#8CF5E4"/><circle cx="53" cy="89" r="2.400" fill="#FFC94D"/>
                <rect x="4" y="33" width="13" height="23" rx="6.500" fill="url(#pad)"/><rect x="79" y="33" width="13" height="23" rx="6.500" fill="url(#pad)"/>
                <rect x="11" y="18" width="74" height="54" rx="21" fill="url(#shell)"/><path d="M31 22.500h27" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".45"/>
                <rect x="19" y="27" width="58" height="36" rx="15" fill="url(#visor)"/>
                <g class="eyes" fill="url(#eye)"><rect x="31.500" y="36" width="8.500" height="13" rx="4.250"/><rect x="56" y="36" width="8.500" height="13" rx="4.250"/></g>
                <ellipse class="talk" cx="48" cy="54.500" rx="5.500" ry="4" fill="#5FEBDC"/>
                <path class="mouth" d="M43.500 55.500q4.500-3 9 0" stroke="#5FEBDC" stroke-width="3" stroke-linecap="round"/>
            </g></g></g>
        </svg>

        <h1><span lang="km">{{ $kh }}</span><span lang="en">{{ $en }}</span></h1>
        <p><span lang="km">{{ $khHint }}</span><span lang="en">{{ $enHint }}</span></p>
        <nav>
            @if ($retry ?? false)
                <a href="{{ $again }}" target="_top" id="again"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.300 6.300"/><path d="M20 4.500V11h-6.500"/></svg><span lang="km">ព្យាយាមម្តងទៀត</span><span lang="en">Try again</span></a>
            @endif
            <a href="/" target="_top"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 11 8-7 8 7v7.500a1.500 1.500 0 0 1-1.500 1.500h-13A1.500 1.500 0 0 1 4 18.500Z"/><path d="M9.500 20v-6h5v6"/></svg><span lang="km">ទៅទំព័រដើម</span><span lang="en">Go to the home page</span></a>
        </nav>
        @if ($auto)
            <p class="auto" id="auto" role="status" hidden></p>
        @endif
        <button type="button" class="listen" id="listen" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6.500 9H3.500v6h3L11 19Z"/><path d="M15 9a4.200 4.200 0 0 1 0 6M17.800 6.200a8.200 8.200 0 0 1 0 11.600"/></svg><span lang="km">ស្តាប់សំឡេង</span><span lang="en">Listen</span></button>
        <small><span lang="km">លេខកូដ</span><span lang="en">Code</span> {{ $code }}</small>
    </main>
    <script>
        (function (root) {
            var auto = document.getElementById('auto'), say = null;
            var words = {
                trying: { km: 'កំពុងពិនិត្យឡើងវិញដោយស្វ័យប្រវត្តិ។ ទំព័រនឹងបើកដោយខ្លួនឯង', en: 'Checking again by itself. The page will open when it is ready' },
                ready: { km: 'ដំណើរការវិញហើយ កំពុងបើកទំព័រ', en: 'Working again. Opening the page' },
                tired: { km: 'នៅមិនទាន់ដំណើរការទេ។ សូមសាកម្តងទៀតពេលក្រោយ', en: 'Still not working. Please try again later' }
            };
            var show = function (key) { say = key || say; if (auto && say) { auto.hidden = false; auto.textContent = words[say][root.lang] } };
            var title = { km: @json($kh), en: @json($en) };
            var turn = function () {
                document.title = title[root.lang] + ' | E-LMS';
                document.querySelectorAll('[data-lang]').forEach(function (button) { button.setAttribute('aria-pressed', button.dataset.lang === root.lang) });
                show();
            };
            document.querySelectorAll('[data-lang]').forEach(function (button) {
                button.addEventListener('click', function () {
                    root.lang = button.dataset.lang;
                    try { localStorage.setItem('elms_lang', root.lang) } catch (e) {}
                    turn();
                });
            });
            turn();

            // The robot says what happened. Browsers allow that only after a touch: until then it waits for the first one.
            var voice = new Audio(), listen = document.getElementById('listen'), scene = document.getElementById('scene');
            var talk = function () { voice.src = '/sounds/' + root.lang + '/e{{ $code }}.mp3?v=2'; return voice.play() };
            voice.addEventListener('playing', function () { scene.classList.add('talking'); quiet() });
            ['pause', 'ended', 'error'].forEach(function (name) { voice.addEventListener(name, function () { scene.classList.remove('talking') }) });
            var touches = ['pointerdown', 'pointerup', 'click', 'keydown'];
            var first = function (event) { if (!(event.target.closest && event.target.closest('a, button'))) talk().catch(function () {}) };
            var quiet = function () { touches.forEach(function (name) { removeEventListener(name, first, true) }) };
            listen.hidden = false;
            listen.addEventListener('click', function () { talk().catch(function () {}) });
            var muted = false;
            try { muted = localStorage.getItem('elms_sound') === 'off' } catch (e) {}
            if (!muted) { touches.forEach(function (name) { addEventListener(name, first, true) }); talk().catch(function () {}) }

            // Most of these last a minute, while a new version starts. Few tries, further and further apart and not
            // all at the same second, so that they do not hold the server down.
            if (!auto || window.top !== window) return;
            var waits = [4, 8, 15, 25, 40, 60], tries = 0;
            var next = function () {
                if (tries >= waits.length) return show('tired');
                setTimeout(check, (waits[tries++] + Math.random() * 3) * 1000);
            };
            var check = function () {
                if (document.hidden) return document.addEventListener('visibilitychange', check, { once: true });
                fetch(location.href, { method: 'HEAD', cache: 'no-store', credentials: 'same-origin' }).then(function (answer) {
                    if (answer.status >= 500) return next();
                    show('ready');
                    document.getElementById('scene').classList.add('mended');
                    setTimeout(function () { location.reload() }, 700);
                }, next);
            };
            show('trying');
            next();
        })(document.documentElement);
    </script>
</body>
</html>
