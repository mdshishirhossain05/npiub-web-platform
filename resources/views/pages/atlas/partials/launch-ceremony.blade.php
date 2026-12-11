{{-- The inauguration screen, shown over the home page while the owner has the
     launch ceremony switched on (Admin > Website launch). One button; a
     ten-second countdown; then the site is revealed. Self-contained: no build
     step, so it works with whatever assets are deployed. --}}
<div id="launch-ceremony" class="launch" role="dialog" aria-modal="true" aria-labelledby="launch-title" data-complete-url="{{ route('launch.complete') }}" data-token="{{ csrf_token() }}">
    <div class="launch-glow" aria-hidden="true"></div>
    <div class="launch-stage" data-stage="invite">
        <img class="launch-crest" src="{{ \App\Support\Crest::at(240) }}" alt="" width="120" height="120">
        <p class="launch-kicker">NPI University of Bangladesh</p>
        <h1 id="launch-title" class="launch-title">Inauguration of the new website</h1>
        <p class="launch-sub">North Pacific International University of Bangladesh</p>
        <button type="button" class="launch-button" data-launch-start>
            <span>Inaugurate</span>
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </div>
    <div class="launch-stage" data-stage="count" hidden>
        <p class="launch-kicker">The new website opens in</p>
        <div class="launch-ring" aria-hidden="true"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="54" class="launch-ring-track"/><circle cx="60" cy="60" r="54" class="launch-ring-bar"/></svg><span class="launch-number" data-launch-number>10</span></div>
        <p class="launch-live" aria-live="assertive" data-launch-live></p>
    </div>
    <div class="launch-stage" data-stage="open" hidden>
        <img class="launch-crest" src="{{ \App\Support\Crest::at(240) }}" alt="" width="120" height="120">
        <h2 class="launch-title">Welcome to the new website</h2>
        <p class="launch-sub">npiub.edu.bd</p>
    </div>
    <canvas class="launch-confetti" aria-hidden="true"></canvas>
</div>
<style>
.launch{position:fixed;inset:0;z-index:2147483000;display:grid;place-items:center;overflow:hidden;color:#fff;text-align:center;background:radial-gradient(120% 90% at 50% 10%,#3c2a57 0%,#241a35 55%,#140e1f 100%);font-family:"Manrope Variable",Arial,sans-serif;transition:opacity .9s ease,visibility .9s}
.launch.is-done{opacity:0;visibility:hidden}
.launch-glow{position:absolute;width:70vmax;height:70vmax;border-radius:50%;background:radial-gradient(circle,rgba(201,168,255,.22),transparent 62%);animation:launch-breathe 6s ease-in-out infinite}
.launch-stage{position:relative;display:grid;justify-items:center;gap:1rem;padding:2rem;max-width:56rem}
.launch-stage[hidden]{display:none}
.launch-crest{width:clamp(84px,11vw,128px);height:auto;filter:drop-shadow(0 10px 30px rgba(0,0,0,.35))}
.launch-kicker{margin:0;font-size:clamp(.8rem,1.2vw,1rem);font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#d9c8ff}
.launch-title{margin:0;font-size:clamp(2rem,5.4vw,4.6rem);font-weight:800;letter-spacing:-.04em;line-height:1.05}
.launch-sub{margin:0;font-size:clamp(1rem,1.6vw,1.3rem);color:#cfc6dd}
.launch-button{margin-top:1.5rem;display:inline-flex;align-items:center;gap:.8rem;padding:1.15rem 2.4rem;border:0;border-radius:999px;background:linear-gradient(135deg,#f6d27a,#e9a93c);color:#2a1b07;font:inherit;font-size:clamp(1.15rem,2vw,1.6rem);font-weight:800;letter-spacing:.02em;cursor:pointer;box-shadow:0 18px 50px rgba(233,169,60,.35),0 0 0 0 rgba(246,210,122,.6);animation:launch-pulse 2.2s ease-out infinite}
.launch-button:hover{transform:translateY(-2px)}
.launch-button:focus-visible{outline:3px solid #fff;outline-offset:4px}
.launch-ring{position:relative;width:min(62vmin,420px);aspect-ratio:1}
.launch-ring svg{width:100%;height:100%;transform:rotate(-90deg)}
.launch-ring-track{fill:none;stroke:rgba(255,255,255,.12);stroke-width:6}
.launch-ring-bar{fill:none;stroke:#f6d27a;stroke-width:6;stroke-linecap:round;stroke-dasharray:339.3;stroke-dashoffset:0;transition:stroke-dashoffset 1s linear}
.launch-number{position:absolute;inset:0;display:grid;place-items:center;font-size:clamp(6rem,24vmin,13rem);font-weight:800;letter-spacing:-.05em;font-variant-numeric:tabular-nums}
.launch-number.tick{animation:launch-tick .9s ease-out}
.launch-live{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.launch-confetti{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
@keyframes launch-pulse{0%{box-shadow:0 18px 50px rgba(233,169,60,.35),0 0 0 0 rgba(246,210,122,.55)}70%{box-shadow:0 18px 50px rgba(233,169,60,.35),0 0 0 26px rgba(246,210,122,0)}100%{box-shadow:0 18px 50px rgba(233,169,60,.35),0 0 0 0 rgba(246,210,122,0)}}
@keyframes launch-breathe{50%{transform:scale(1.08);opacity:.8}}
@keyframes launch-tick{0%{transform:scale(1.35);opacity:0}35%{opacity:1}100%{transform:scale(1)}}
@media(prefers-reduced-motion:reduce){.launch-glow,.launch-button,.launch-number.tick{animation:none}.launch-ring-bar{transition:none}}
html.launch-lock,html.launch-lock body{overflow:hidden}
</style>
<script>
(function () {
    var root = document.getElementById('launch-ceremony');
    if (!root) return;
    document.documentElement.classList.add('launch-lock');
    var stages = {}; root.querySelectorAll('[data-stage]').forEach(function (s) { stages[s.dataset.stage] = s; });
    var show = function (name) { Object.keys(stages).forEach(function (k) { stages[k].hidden = k !== name; }); };
    var num = root.querySelector('[data-launch-number]'), live = root.querySelector('[data-launch-live]'), bar = root.querySelector('.launch-ring-bar');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var started = false;

    function confetti() {
        if (reduce) return;
        var c = root.querySelector('.launch-confetti'), x = c.getContext('2d'), w = c.width = innerWidth * devicePixelRatio, h = c.height = innerHeight * devicePixelRatio;
        var colors = ['#f6d27a', '#e9a93c', '#c9a8ff', '#ffffff', '#7fd1b9', '#ff8fa3'], parts = [];
        for (var i = 0; i < 260; i++) parts.push({ x: w / 2, y: h * .55, vx: (Math.random() - .5) * 26 * devicePixelRatio, vy: (-Math.random() * 24 - 8) * devicePixelRatio, s: (Math.random() * 8 + 5) * devicePixelRatio, r: Math.random() * 6, vr: (Math.random() - .5) * .3, c: colors[i % colors.length] });
        var t0 = performance.now();
        (function frame(t) {
            x.clearRect(0, 0, w, h);
            parts.forEach(function (p) { p.vy += .55 * devicePixelRatio; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr; x.save(); x.translate(p.x, p.y); x.rotate(p.r); x.fillStyle = p.c; x.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); x.restore(); });
            if (t - t0 < 4500) requestAnimationFrame(frame);
        })(t0);
    }

    function finish() {
        show('open');
        confetti();
        try { localStorage.setItem('npiub-launch-seen', '1'); } catch (e) {}
        fetch(root.dataset.completeUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': root.dataset.token, 'Accept': 'application/json' } }).catch(function () {});
        setTimeout(function () {
            root.classList.add('is-done');
            document.documentElement.classList.remove('launch-lock');
            setTimeout(function () { root.remove(); }, 1000);
        }, 3200);
    }

    root.querySelector('[data-launch-start]').addEventListener('click', function () {
        if (started) return; started = true;
        show('count');
        var n = 10, total = 10, len = 339.3;
        var render = function () {
            num.textContent = n; num.classList.remove('tick'); void num.offsetWidth; num.classList.add('tick');
            live.textContent = String(n);
            bar.style.strokeDashoffset = String(len * (1 - n / total));
        };
        render();
        var timer = setInterval(function () {
            n -= 1;
            if (n <= 0) { clearInterval(timer); bar.style.strokeDashoffset = String(len); finish(); return; }
            render();
        }, 1000);
    });
    root.querySelector('[data-launch-start]').focus();
})();
</script>
