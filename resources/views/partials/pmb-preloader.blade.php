@push('styles')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap');

    .pmb-loader[hidden] { display: none; }
    .pmb-loader {
        position: fixed; inset: 0; z-index: 100;
        display: grid; place-content: center; justify-items: center; gap: 16px;
        background: #123b32; color: #fff9e9; text-align: center;
        transition: opacity 260ms ease;
    }
    .pmb-loader.is-leaving { opacity: 0; pointer-events: none; }
    .pmb-loader-logo {
        display: grid; place-items: center;
        width: 96px; height: 96px; border-radius: 26px;
        background: #fff; box-shadow: 0 10px 28px #061e1970;
        animation: pmb-logo-in 600ms ease-out both, pmb-logo-float 2.8s ease-in-out 600ms infinite;
    }
    .pmb-loader-logo img { display: block; width: 60px; height: 60px; object-fit: contain; }
    .pmb-loader strong {
        font-family: 'Amiri', serif; font-size: 2rem; font-weight: 700;
        line-height: 1.2; color: #fff9e9;
        animation: pmb-text-in 700ms ease-out 120ms both;
    }
    .pmb-loader-track { width: 128px; height: 4px; background: #ffffff26; border-radius: 99px; overflow: hidden; }
    .pmb-loader-track::before {
        content: ''; display: block; width: 42%; height: 100%; border-radius: inherit;
        background: #edbd68; animation: pmb-loader-sweep 1.15s ease-in-out infinite alternate;
    }
    html.pmb-loading { overflow: hidden; }
    @keyframes pmb-loader-sweep { to { transform: translateX(138%); } }
    @keyframes pmb-logo-in { from { opacity: 0; transform: scale(.82); } to { opacity: 1; transform: scale(1); } }
    @keyframes pmb-logo-float { 50% { transform: translateY(-5px); } }
    @keyframes pmb-text-in { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    @media (prefers-reduced-motion: reduce) {
        .pmb-loader { transition: none; }
        .pmb-loader-logo, .pmb-loader strong { animation: none; }
        .pmb-loader-track::before { animation: none; width: 100%; }
    }
</style>
@endpush

<div class="pmb-loader" id="pmb-loader" role="status" hidden>
    <div class="pmb-loader-logo">
        <img src="{{ asset('img/logostit.png') }}" alt="" width="60" height="60">
    </div>
    <strong>أَهْلًا وَسَهْلًا</strong>
    <span class="sr-only">DI STIT MAMBAUL HIKMAH</span>
    <span class="pmb-loader-track" aria-hidden="true"></span>
</div>
<script>
    (() => {
        const loader = document.getElementById('pmb-loader');
        const root = document.documentElement;
        loader.hidden = false;
        root.classList.add('pmb-loading');

        const minimumDisplay = new Promise(resolve => setTimeout(resolve, 2000));
        const pageReady = new Promise(resolve => {
            if (document.readyState === 'complete') {
                resolve();
            } else {
                window.addEventListener('load', resolve, { once: true });
            }
        });
        // Allow access to the page if a slow external asset holds the load event.
        let timeout;
        const maximumWait = new Promise(resolve => { timeout = setTimeout(resolve, 10000); });

        Promise.all([minimumDisplay, Promise.race([pageReady, maximumWait])]).then(() => {
            clearTimeout(timeout);
            root.classList.remove('pmb-loading');
            loader.classList.add('is-leaving');
            setTimeout(() => loader.remove(), 280);
        });
    })();
</script>
