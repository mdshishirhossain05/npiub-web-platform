<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Website maintenance | NPIUB</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<style>
html,body{margin:0;height:100%}
body{display:grid;place-items:center;overflow:hidden;color:#fff;text-align:center;background:radial-gradient(120% 90% at 50% 10%,#3c2a57 0%,#241a35 55%,#140e1f 100%);font-family:"Manrope Variable","Manrope",system-ui,Arial,sans-serif}
.glow{position:fixed;width:70vmax;height:70vmax;border-radius:50%;background:radial-gradient(circle,rgba(201,168,255,.22),transparent 62%);animation:breathe 6s ease-in-out infinite;pointer-events:none}
main{position:relative;display:grid;justify-items:center;gap:1rem;padding:2rem;max-width:56rem}
img{width:clamp(84px,11vw,128px);height:auto;filter:drop-shadow(0 10px 30px rgba(0,0,0,.35))}
.kicker{margin:0;font-size:clamp(.8rem,1.2vw,1rem);font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#d9c8ff}
h1{margin:0;font-size:clamp(2rem,5.4vw,4.6rem);font-weight:800;letter-spacing:-.04em;line-height:1.05}
p.sub{margin:0;font-size:clamp(1rem,1.6vw,1.3rem);color:#cfc6dd}
.dots{display:flex;gap:.6rem;margin-top:1.5rem}
.dots span{width:.7rem;height:.7rem;border-radius:50%;background:#f6d27a;animation:dot 1.4s ease-in-out infinite}
.dots span:nth-child(2){animation-delay:.2s}.dots span:nth-child(3){animation-delay:.4s}
@keyframes breathe{50%{transform:scale(1.08);opacity:.8}}
@keyframes dot{0%,100%{opacity:.25;transform:translateY(0)}50%{opacity:1;transform:translateY(-6px)}}
@media(prefers-reduced-motion:reduce){.glow,.dots span{animation:none}}
</style>
</head>
<body>
<div class="glow" aria-hidden="true"></div>
<main>
    <img src="{{ \App\Support\Crest::at(240) }}" alt="" width="120" height="120">
    <p class="kicker">NPI University of Bangladesh</p>
    <h1>Website under maintenance</h1>
    <p class="sub">We are making a few improvements. Please check back shortly.</p>
    <div class="dots" aria-hidden="true"><span></span><span></span><span></span></div>
</main>
</body>
</html>
