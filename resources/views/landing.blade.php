@php
    $k = fn ($v) => 'K' . number_format((float) $v, 0);
    $k2 = fn ($v) => 'K' . number_format((float) $v, 2);
    $first = $products->first();
    $waBase = $whatsapp ? 'https://wa.me/' . $whatsapp : null;
    $tel = $phones[0] ?? null;
    $telHref = $tel ? 'tel:' . preg_replace('/[^\d+]/', '', $tel) : null;
    $waHello = $waBase ? $waBase . '?text=' . rawurlencode("Hello {$name}, I would like to apply for a loan. My name is ") : null;
    $applyHref = $waHello ?? $telHref ?? '#contact';
    $short = \Illuminate\Support\Str::before($name, ' Money') ?: $name;
    $accents = ['orange', 'violet', 'green', 'blue', 'pink'];

    $i = [
        'wa' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.5-.3Z"/></svg>',
        'arrow' => '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.14-3.76a.75.75 0 1 1 1-1.11l5.5 5a.75.75 0 0 1 0 1.11l-5.5 5a.75.75 0 1 1-1-1.11l4.14-3.76H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>',
        'tick' => '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>',
        'doc' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>',
        'phone' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>',
        'receipt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2v20l3-2 3 2 2-2 2 2 3-2 3 2V2l-3 2-3-2-2 2-2-2-3 2Z"/><path d="M8 9h8M8 13h6"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
        'pen' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
        'cash' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>',
        'bell' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>',
        'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
        'chat' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>',
        'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        'pin' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
        'stall' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0V9Z"/><path d="M5 13v7h14v-7"/></svg>',
        'case' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/></svg>',
        'leaf' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21V11"/><path d="M12 11c0-4 3-7 7-7 0 4-3 7-7 7Z"/><path d="M12 14c0-3-2.5-5.5-6-5.5 0 3 2.5 5.5 6 5.5Z"/><path d="M5 21h14"/></svg>',
        'shop' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>',
    ];
    $iconFor = function ($p) use ($i) {
        $n = strtolower($p['name']);
        return match (true) {
            str_contains($n, 'agri') || str_contains($n, 'farm') => $i['leaf'],
            str_contains($n, 'sme') || str_contains($n, 'business') => $i['shop'],
            $p['frequency'] === 'Daily' || str_contains($n, 'market') => $i['stall'],
            default => $i['case'],
        };
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $name }}{{ $tagline ? " · $tagline" : '' }}</title>
<meta name="description" content="{{ $name }}: loans for traders, farmers, workers and small businesses{{ $address ? ' in ' . $address : '' }}. See exactly what you repay before you apply.">
<meta name="theme-color" content="#0a1628">
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta property="og:title" content="{{ $name }}">
<meta property="og:description" content="Grow today. Pay as you earn. See what you repay before you apply.">
<meta property="og:image" content="{{ asset('images/chilimbitso-mark.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --navy-950: #07101f; --navy-900: #0a1628; --navy-800: #11234a; --royal: #1b3fbf; --sky: #5aa9ff;
  --orange: #f26b1d; --orange-600: #d95a10; --amber: #fbbf24;
  --ink: #0b1324; --muted: #5b6a80; --line: #e4e9f1; --bg: #f5f7fb;
  --display: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
  --ease: cubic-bezier(.16, 1, .3, 1);
  --t-orange: linear-gradient(135deg, #ff9a3d, #f26b1d); --t-violet: linear-gradient(135deg, #a78bfa, #6d28d9);
  --t-green: linear-gradient(135deg, #4ade80, #15803d); --t-blue: linear-gradient(135deg, #60a5fa, #1d4ed8);
  --t-pink: linear-gradient(135deg, #f472b6, #be185d);
}
* { box-sizing: border-box; }
html { scroll-behavior: smooth; scroll-padding-top: 5rem; }
body { margin: 0; font: 16px/1.6 Inter, system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--ink); background: var(--bg); -webkit-font-smoothing: antialiased; overflow-x: hidden; }
img { max-width: 100%; display: block; }
a { color: inherit; }
.wrap { width: min(1200px, 100% - 2.5rem); margin-inline: auto; }
:focus-visible { outline: 3px solid var(--orange); outline-offset: 3px; border-radius: .5rem; }
@media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation: none !important; transition: none !important; } }

.hl { background: linear-gradient(92deg, #ffb86b 0%, var(--orange) 55%, #ff8a3d 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: .6rem; padding: 1rem 1.5rem; border-radius: 9999px; font: 700 1rem/1 var(--display); text-decoration: none; border: 0; cursor: pointer; white-space: nowrap; transition: transform .25s var(--ease), box-shadow .25s, background .2s; }
.btn svg { width: 1.2rem; height: 1.2rem; flex-shrink: 0; }
.btn:hover { transform: translateY(-2px); }
.btn-primary { background: var(--orange); color: #fff; box-shadow: 0 14px 34px -12px rgb(242 107 29 / .85), inset 0 1px 0 rgb(255 255 255 / .25); }
.btn-primary:hover { background: var(--orange-600); }
.btn-wa { background: #25d366; color: #04260f; box-shadow: 0 14px 34px -12px rgb(37 211 102 / .8); }
.btn-wa:hover { background: #1ec25d; }
.btn-glass { background: rgb(255 255 255 / .08); color: #fff; box-shadow: inset 0 0 0 1px rgb(255 255 255 / .2); backdrop-filter: blur(8px); }
.btn-glass:hover { background: rgb(255 255 255 / .15); }
.btn-white { background: #fff; color: var(--navy-900); box-shadow: 0 14px 30px -16px rgb(0 0 0 / .5); }
.btn-dark { background: var(--navy-900); color: #fff; }
.btn-dark:hover { background: var(--navy-800); }
.btn-block { width: 100%; }

.top { position: fixed; inset: 0 0 auto; z-index: 50; transition: background .3s, box-shadow .3s; }
.top.solid { background: rgb(7 16 31 / .86); backdrop-filter: saturate(1.5) blur(16px); -webkit-backdrop-filter: saturate(1.5) blur(16px); box-shadow: 0 1px 0 rgb(255 255 255 / .06); }
.top .wrap { display: flex; align-items: center; justify-content: space-between; gap: 1rem; height: 4.75rem; }
.brand { display: inline-flex; align-items: center; gap: .75rem; text-decoration: none; color: #fff; }
.brand img { width: 2.75rem; height: 2.75rem; border-radius: 50%; box-shadow: 0 0 0 3px rgb(242 107 29 / .3), 0 8px 20px -6px rgb(242 107 29 / .6); }
.brand b { display: block; font: 800 1.2rem/1.05 var(--display); letter-spacing: -.02em; }
.brand small { display: block; font: 700 .64rem/1.4 var(--display); letter-spacing: .16em; text-transform: uppercase; color: #fdba74; }
.nav { display: flex; align-items: center; gap: 1.75rem; }
.nav a.link { color: #c9d4e6; text-decoration: none; font-size: .93rem; font-weight: 500; transition: color .15s; }
.nav a.link:hover { color: #fff; }
.nav .btn { padding: .72rem 1.15rem; font-size: .9rem; }
@media (max-width: 900px) { .nav a.link { display: none; } }
@media (max-width: 520px) { .nav .btn-glass { display: none; } .brand small { display: none; } }

.hero { position: relative; overflow: hidden; color: #fff; padding: 8.5rem 0 9rem; background:
  radial-gradient(60rem 36rem at 82% 8%, rgb(27 63 191 / .75), transparent 62%),
  radial-gradient(40rem 30rem at 70% 70%, rgb(242 107 29 / .38), transparent 65%),
  radial-gradient(50rem 30rem at -10% 100%, rgb(90 169 255 / .18), transparent 60%),
  linear-gradient(180deg, var(--navy-950), var(--navy-900)); }
.hero::before { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgb(255 255 255 / .045) 1px, transparent 1px), linear-gradient(90deg, rgb(255 255 255 / .045) 1px, transparent 1px); background-size: 56px 56px; mask-image: radial-gradient(ellipse at 60% 30%, #000 20%, transparent 70%); -webkit-mask-image: radial-gradient(ellipse at 60% 30%, #000 20%, transparent 70%); }
.hero .wrap { position: relative; display: grid; gap: 4rem; align-items: center; }
@media (min-width: 1020px) { .hero .wrap { grid-template-columns: 1.08fr .92fr; } }
.kick { display: inline-flex; align-items: center; gap: .65rem; padding: .45rem .95rem .45rem .5rem; border-radius: 9999px; background: rgb(255 255 255 / .07); box-shadow: inset 0 0 0 1px rgb(255 255 255 / .14); font: 600 .84rem/1 Inter, sans-serif; color: #e2e8f0; }
.kick b { padding: .3rem .6rem; border-radius: 9999px; background: var(--orange); color: #fff; font: 800 .7rem/1 var(--display); letter-spacing: .08em; text-transform: uppercase; }
.hero h1 { font: 800 clamp(3rem, 7.4vw, 5.9rem)/.96 var(--display); letter-spacing: -.045em; margin: 1.4rem 0 1.5rem; }
.hero h1 span { display: block; }
.lead { font-size: clamp(1.08rem, 1.7vw, 1.28rem); line-height: 1.55; color: #c3cfe3; max-width: 35rem; margin: 0 0 2.2rem; }
.lead b { color: #fff; font-weight: 600; }
.cta { display: flex; flex-wrap: wrap; gap: .8rem; }
.facts { display: flex; flex-wrap: wrap; gap: 1rem 0; margin-top: 2.8rem; max-width: 38rem; }
.fact { flex: 1 1 auto; padding: .2rem 1.4rem; border-left: 1px solid rgb(255 255 255 / .14); }
.fact:first-child { padding-left: 0; border-left: 0; }
.fact strong { display: block; white-space: nowrap; font: 800 1.45rem/1.1 var(--display); letter-spacing: -.03em; }
.fact span { font-size: .82rem; color: #93a4c2; }

.stage { position: relative; min-height: 36rem; display: grid; place-items: center; }
.stage::before { content: ""; position: absolute; width: 26rem; height: 26rem; border-radius: 50%; background: radial-gradient(circle, rgb(242 107 29 / .55), rgb(27 63 191 / .25) 55%, transparent 70%); filter: blur(30px); }
.phone { position: relative; width: 17.5rem; padding: .7rem; border-radius: 2.8rem; background: linear-gradient(160deg, #3b4b6e, #0d1628 40%, #1d2a45); box-shadow: 0 60px 100px -30px rgb(0 0 0 / .8), inset 0 0 0 1.5px rgb(255 255 255 / .18); transform: rotate(-4deg); animation: phoneIn 1s var(--ease) both; }
@keyframes phoneIn { from { opacity: 0; transform: translateY(40px) rotate(-8deg); } to { opacity: 1; transform: rotate(-4deg); } }
.screen { position: relative; border-radius: 2.2rem; overflow: hidden; background: #f4f6fb; color: var(--ink); min-height: 33rem; }
.notch { position: absolute; top: .55rem; left: 50%; translate: -50% 0; width: 5.5rem; height: 1.45rem; border-radius: 1rem; background: #05080f; z-index: 2; }
.app-head { padding: 2.6rem 1.1rem 4.6rem; background: radial-gradient(14rem 10rem at 100% 0%, rgb(242 107 29 / .55), transparent 70%), linear-gradient(160deg, var(--navy-800), var(--navy-950)); color: #fff; }
.app-head .row { display: flex; align-items: center; justify-content: space-between; }
.app-head img { width: 1.8rem; height: 1.8rem; border-radius: 50%; }
.app-head small { font-size: .68rem; color: #a9b8d3; }
.app-head h4 { margin: .9rem 0 0; font: 700 .95rem var(--display); }
.bal { margin: -3.7rem .8rem 0; padding: 1rem; border-radius: 1.2rem; background: #fff; box-shadow: 0 16px 30px -18px rgb(10 22 40 / .45); position: relative; }
.bal .lbl { font-size: .66rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.bal .amt { font: 800 1.6rem/1.1 var(--display); letter-spacing: -.03em; margin: .2rem 0 .7rem; }
.bar { height: .45rem; border-radius: 9999px; background: #e9edf4; overflow: hidden; }
.bar i { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--orange), var(--amber)); animation: grow 1.6s .4s var(--ease) both; }
@keyframes grow { from { width: 0; } }
.bal .meta { display: flex; justify-content: space-between; font-size: .66rem; color: var(--muted); margin-top: .4rem; }
.next { margin: .8rem .8rem 0; padding: .8rem .9rem; border-radius: 1rem; background: var(--navy-900); color: #fff; display: flex; align-items: center; justify-content: space-between; }
.next small { display: block; font-size: .64rem; color: #9fb0cc; }
.next b { font: 800 1rem var(--display); }
.next span.pay { padding: .45rem .75rem; border-radius: 9999px; background: var(--orange); font: 700 .7rem var(--display); }
.list { margin: .8rem .8rem 1rem; display: grid; gap: .45rem; }
.list div { display: flex; align-items: center; gap: .6rem; padding: .55rem .65rem; border-radius: .8rem; background: #fff; font-size: .7rem; }
.list i { width: 1.6rem; height: 1.6rem; border-radius: .5rem; display: grid; place-items: center; color: #fff; flex-shrink: 0; }
.list i svg { width: .85rem; height: .85rem; }
.list span { flex: 1; color: var(--muted); }
.list span b { display: block; color: var(--ink); font-weight: 600; }
.list em { font-style: normal; font-weight: 700; }

.float { position: absolute; display: flex; align-items: center; gap: .75rem; padding: .75rem 1rem .75rem .75rem; border-radius: 1.1rem; background: rgb(255 255 255 / .93); color: var(--ink); box-shadow: 0 24px 50px -20px rgb(0 0 0 / .6), inset 0 0 0 1px rgb(255 255 255 / .6); backdrop-filter: blur(10px); white-space: nowrap; animation: bob 6s ease-in-out infinite, pop .8s var(--ease) both; }
.float .tile { width: 2.6rem; height: 2.6rem; }
.float b { display: block; font: 800 .9rem/1.2 var(--display); }
.float small { font-size: .74rem; color: var(--muted); }
.f1 { top: 6%; left: -6%; animation-delay: 0s, .5s; }
.f2 { top: 30%; right: -3%; animation-delay: -2s, .7s; }
.f3 { bottom: 26%; left: -12%; animation-delay: -4s, .9s; }
.f4 { bottom: -1%; right: -4%; animation-delay: -3s, 1.1s; }
@keyframes bob { 50% { translate: 0 -10px; } }
@keyframes pop { from { opacity: 0; scale: .85; } }
@media (max-width: 1019px) { .stage { min-height: 34rem; } .f1 { left: 0; } .f2 { right: 0; } .f3 { left: 0; } }
@media (max-width: 560px) { .float { scale: .82; } .f1 { left: -1.5rem; } .f2 { right: -1.5rem; } .f3 { left: -1.5rem; } .f4 { right: -1rem; } .stage { min-height: 33rem; } }

.tile { display: grid; place-items: center; width: 3.1rem; height: 3.1rem; border-radius: .95rem; color: #fff; flex-shrink: 0; }
.tile svg { width: 1.4rem; height: 1.4rem; }
.t-orange { background: var(--t-orange); box-shadow: 0 10px 22px -10px rgb(242 107 29 / .9), inset 0 1px 0 rgb(255 255 255 / .35); }
.t-violet { background: var(--t-violet); box-shadow: 0 10px 22px -10px rgb(109 40 217 / .9), inset 0 1px 0 rgb(255 255 255 / .35); }
.t-green { background: var(--t-green); box-shadow: 0 10px 22px -10px rgb(21 128 61 / .9), inset 0 1px 0 rgb(255 255 255 / .35); }
.t-blue { background: var(--t-blue); box-shadow: 0 10px 22px -10px rgb(29 78 216 / .9), inset 0 1px 0 rgb(255 255 255 / .35); }
.t-pink { background: var(--t-pink); box-shadow: 0 10px 22px -10px rgb(190 24 93 / .9), inset 0 1px 0 rgb(255 255 255 / .35); }

.pillars { position: relative; z-index: 2; margin-top: -4.5rem; }
.pillars .wrap { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); padding: 1.6rem; border-radius: 1.6rem; background: #fff; box-shadow: 0 40px 80px -40px rgb(10 22 40 / .45), 0 0 0 1px var(--line); }
.pillar { display: flex; gap: 1rem; align-items: flex-start; padding: .6rem 1.2rem; }
.pillar + .pillar { border-left: 1px solid var(--line); }
@media (max-width: 760px) { .pillar + .pillar { border-left: 0; border-top: 1px solid var(--line); padding-top: 1.2rem; margin-top: .6rem; } }
.pillar h3 { margin: 0 0 .2rem; font: 800 .82rem/1.3 var(--display); letter-spacing: .1em; text-transform: uppercase; }
.pillar p { margin: 0; color: var(--muted); font-size: .92rem; line-height: 1.5; }

section.block { padding: 7rem 0; }
.head { max-width: 46rem; margin-bottom: 3.2rem; }
.head.center { margin-inline: auto; text-align: center; }
.eyebrow { display: inline-flex; align-items: center; gap: .6rem; font: 800 .78rem/1 var(--display); letter-spacing: .18em; text-transform: uppercase; color: var(--orange-600); }
.eyebrow::before { content: ""; width: 1.6rem; height: 3px; border-radius: 3px; background: var(--orange); }
.center .eyebrow::after { content: ""; width: 1.6rem; height: 3px; border-radius: 3px; background: var(--orange); }
h2.title { font: 800 clamp(2.2rem, 4.6vw, 3.6rem)/1.02 var(--display); letter-spacing: -.04em; margin: 1rem 0 1rem; }
.head p { color: var(--muted); font-size: 1.12rem; margin: 0; }
.dark { color: #fff; background: radial-gradient(50rem 30rem at 100% 0%, rgb(27 63 191 / .55), transparent 60%), radial-gradient(40rem 26rem at 0% 100%, rgb(242 107 29 / .25), transparent 60%), var(--navy-950); }
.dark .head p { color: #a9b8d3; }
.dark .eyebrow { color: #fdba74; }

.loans { display: grid; gap: 1.3rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
.loan { position: relative; display: flex; flex-direction: column; padding: 1.8rem; border-radius: 1.6rem; background: #fff; box-shadow: 0 0 0 1px var(--line); overflow: hidden; transition: transform .35s var(--ease), box-shadow .35s, opacity .8s var(--ease); }
.loan::after { content: ""; position: absolute; inset: 0 0 auto; height: 5px; background: var(--grad); }
.loan:hover { transform: translateY(-6px); box-shadow: 0 0 0 1px var(--line), 0 30px 60px -30px rgb(10 22 40 / .4); }
.loan .top-row { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.4rem; }
.chip { padding: .4rem .7rem; border-radius: 9999px; background: var(--bg); font: 700 .72rem/1 var(--display); letter-spacing: .04em; color: var(--muted); }
.loan h3 { margin: 0 0 .4rem; font: 800 1.35rem/1.2 var(--display); letter-spacing: -.02em; }
.loan p { margin: 0 0 1.4rem; color: var(--muted); font-size: .93rem; }
.upto { font: 600 .8rem var(--display); color: var(--muted); text-transform: uppercase; letter-spacing: .08em; }
.upto strong { display: block; font: 800 2.3rem/1.05 var(--display); letter-spacing: -.04em; color: var(--ink); text-transform: none; }
.loan ul { list-style: none; padding: 1.2rem 0 0; margin: 1.2rem 0 1.6rem; border-top: 1px dashed var(--line); display: grid; gap: .6rem; font-size: .9rem; }
.loan li { display: flex; gap: .6rem; }
.loan li svg { width: 1.1rem; height: 1.1rem; flex-shrink: 0; margin-top: .2rem; color: #16a34a; }
.loan .btn { margin-top: auto; }

.chain { position: relative; display: grid; gap: 1.2rem; grid-template-columns: repeat(5, 1fr); counter-reset: s; }
.chain::before { content: ""; position: absolute; top: 2rem; left: 10%; right: 10%; height: 3px; border-radius: 3px; background: linear-gradient(90deg, var(--orange), #f472b6, #a78bfa, #60a5fa, #4ade80); opacity: .75; }
.link-step { position: relative; text-align: center; }
.link-step .tile { width: 4rem; height: 4rem; border-radius: 50%; margin: 0 auto 1.2rem; outline: 6px solid var(--navy-950); }
.link-step .tile svg { width: 1.6rem; height: 1.6rem; }
.link-step h3 { margin: 0 0 .4rem; font: 800 1.15rem var(--display); }
.link-step h3::before { counter-increment: s; content: "0" counter(s); color: #fdba74; font-size: .78rem; letter-spacing: .1em; display: block; margin-bottom: .2rem; }
.link-step p { margin: 0; color: #a9b8d3; font-size: .9rem; }
@media (max-width: 900px) {
  .chain { grid-template-columns: 1fr; gap: 0; }
  .chain::before { top: 2rem; bottom: 2rem; left: 2rem; right: auto; width: 3px; height: auto; background: linear-gradient(180deg, var(--orange), #f472b6, #a78bfa, #60a5fa, #4ade80); }
  .link-step { display: grid; grid-template-columns: 4rem 1fr; gap: 1.2rem; text-align: left; padding-bottom: 1.8rem; }
  .link-step .tile { margin: 0; }
}

.calc-wrap { display: grid; gap: 3rem; align-items: center; }
@media (min-width: 980px) { .calc-wrap { grid-template-columns: .9fr 1.1fr; } }
.ticks { list-style: none; padding: 0; margin: 2rem 0 0; display: grid; gap: .9rem; }
.ticks li { display: flex; gap: .8rem; align-items: center; font-weight: 500; }
.ticks li i { width: 1.9rem; height: 1.9rem; border-radius: 50%; display: grid; place-items: center; background: #dcfce7; color: #16a34a; flex-shrink: 0; }
.ticks li i svg { width: 1rem; height: 1rem; }
.calc { padding: 2rem; border-radius: 2rem; background: #fff; box-shadow: 0 50px 100px -50px rgb(10 22 40 / .55), 0 0 0 1px var(--line); }
.seg { display: flex; gap: .35rem; padding: .35rem; border-radius: 9999px; background: #eef2f8; overflow-x: auto; scrollbar-width: none; margin-bottom: 1.8rem; }
.seg::-webkit-scrollbar { display: none; }
.seg button { flex: 1 0 auto; padding: .7rem 1rem; border: 0; border-radius: 9999px; background: transparent; font: 700 .85rem/1.1 var(--display); color: var(--muted); cursor: pointer; transition: background .2s, color .2s, box-shadow .2s; }
.seg button[aria-pressed="true"] { background: var(--navy-900); color: #fff; box-shadow: 0 8px 18px -8px rgb(10 22 40 / .6); }
.field { margin-bottom: 1.5rem; }
.field-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: .7rem; }
.field-top label { font-weight: 600; color: var(--muted); }
.field-top output { font: 800 1.8rem/1 var(--display); letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
.field-top output small { font: 600 .9rem Inter, sans-serif; color: var(--muted); margin-left: .25rem; }
input[type=range] { -webkit-appearance: none; appearance: none; width: 100%; height: .6rem; border-radius: 9999px; background: linear-gradient(90deg, var(--orange) var(--fill, 50%), #e5eaf2 var(--fill, 50%)); outline: none; cursor: pointer; }
input[type=range]::-webkit-slider-thumb { -webkit-appearance: none; width: 1.8rem; height: 1.8rem; border-radius: 50%; background: #fff; border: 4px solid var(--orange); box-shadow: 0 6px 14px -4px rgb(242 107 29 / .7); transition: transform .15s; }
input[type=range]::-webkit-slider-thumb:active { transform: scale(1.15); }
input[type=range]::-moz-range-thumb { width: 1.4rem; height: 1.4rem; border-radius: 50%; background: #fff; border: 4px solid var(--orange); }
input[type=range]:disabled { opacity: .5; }
.range-ends { display: flex; justify-content: space-between; font-size: .78rem; color: #94a3b8; margin-top: .45rem; }
.result { margin: 1.8rem 0 1.3rem; padding: 1.5rem; border-radius: 1.4rem; color: #fff; background: radial-gradient(20rem 12rem at 100% 0%, rgb(242 107 29 / .5), transparent 70%), linear-gradient(135deg, var(--navy-900), var(--navy-800)); transition: opacity .2s; }
.result.loading { opacity: .65; }
.result .lbl { font: 700 .72rem var(--display); letter-spacing: .12em; text-transform: uppercase; color: #9fb0cc; }
.result .big { display: flex; align-items: baseline; gap: .5rem; flex-wrap: wrap; margin-top: .3rem; }
.result .big strong { font: 800 clamp(2.3rem, 5vw, 3rem)/1 var(--display); letter-spacing: -.04em; font-variant-numeric: tabular-nums; }
.result .big span { color: #c7d2e4; }
.result .then { margin-top: .4rem; font-size: .88rem; color: #fdba74; }
.result dl { display: grid; grid-template-columns: repeat(3, 1fr); gap: .8rem; margin: 1.2rem 0 0; padding-top: 1.1rem; border-top: 1px solid rgb(255 255 255 / .12); }
.result dt { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #94a3c0; }
.result dd { margin: .2rem 0 0; font: 800 1.1rem var(--display); font-variant-numeric: tabular-nums; }
.fine { margin: .9rem 0 0; font-size: .78rem; color: #94a3b8; text-align: center; }

.split { display: grid; gap: 3rem; }
@media (min-width: 960px) { .split { grid-template-columns: 1fr 1fr; align-items: start; } }
.docs { display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
.docs div { display: flex; gap: .85rem; align-items: center; padding: 1rem 1.1rem; border-radius: 1.1rem; background: #fff; box-shadow: 0 0 0 1px var(--line); font-weight: 600; font-size: .95rem; }
.docs .tile { width: 2.4rem; height: 2.4rem; border-radius: .75rem; }
.docs .tile svg { width: 1.1rem; height: 1.1rem; }
.promise { padding: 2.4rem; border-radius: 2rem; color: #fff; background: radial-gradient(30rem 20rem at 100% 0%, rgb(242 107 29 / .45), transparent 65%), radial-gradient(30rem 20rem at 0% 100%, rgb(27 63 191 / .5), transparent 65%), var(--navy-950); box-shadow: 0 40px 80px -40px rgb(10 22 40 / .8); }
.promise h3 { font: 800 2rem/1.1 var(--display); letter-spacing: -.03em; margin: 0 0 1.6rem; }
.promise ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 1.3rem; }
.promise li { display: flex; gap: 1rem; color: #c3cfe3; font-size: .95rem; }
.promise li b { color: #fff; display: block; font: 800 1.02rem var(--display); margin-bottom: .1rem; }
.promise .tile { width: 2.6rem; height: 2.6rem; border-radius: .8rem; }
.promise .tile svg { width: 1.2rem; height: 1.2rem; }

.faq { max-width: 52rem; margin-inline: auto; display: grid; gap: .8rem; }
.faq details { border-radius: 1.2rem; background: #fff; box-shadow: 0 0 0 1px var(--line); transition: box-shadow .2s, opacity .8s var(--ease), transform .8s var(--ease); }
.faq details[open] { box-shadow: 0 0 0 2px var(--orange), 0 20px 40px -28px rgb(242 107 29 / .6); }
.faq summary { list-style: none; display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.25rem 1.4rem; cursor: pointer; font: 700 1.06rem var(--display); }
.faq summary::-webkit-details-marker { display: none; }
.faq summary::after { content: "+"; display: grid; place-items: center; width: 2rem; height: 2rem; flex-shrink: 0; border-radius: 50%; background: var(--bg); font: 700 1.3rem/1 Inter, sans-serif; color: var(--orange-600); transition: transform .25s var(--ease), background .2s; }
.faq details[open] summary::after { transform: rotate(45deg); background: var(--orange); color: #fff; }
.faq .ans { padding: 0 1.4rem 1.3rem; color: var(--muted); }
.faq .ans p { margin: 0 0 .6rem; }

.contact { display: grid; gap: 1.2rem; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }
.place { display: flex; gap: 1rem; padding: 1.5rem; border-radius: 1.4rem; background: #fff; box-shadow: 0 0 0 1px var(--line); }
.place .tile { width: 2.7rem; height: 2.7rem; border-radius: .8rem; }
.place .tile svg { width: 1.2rem; height: 1.2rem; }
.place h3 { margin: 0 0 .2rem; font: 800 1.05rem var(--display); }
.place p { margin: 0; color: var(--muted); font-size: .93rem; }
.place a { color: var(--orange-600); font-weight: 700; text-decoration: none; }
.place a:hover { text-decoration: underline; }

.final { position: relative; overflow: hidden; margin-top: 4rem; padding: clamp(2.4rem, 6vw, 4.5rem); border-radius: 2.2rem; color: #fff; text-align: center; background: radial-gradient(30rem 20rem at 0% 0%, rgb(255 255 255 / .25), transparent 60%), linear-gradient(120deg, #ff8a3d, var(--orange) 45%, #e14d0b); box-shadow: 0 50px 90px -40px rgb(242 107 29 / .9); }
.final::after { content: ""; position: absolute; right: -5rem; bottom: -7rem; width: 22rem; height: 22rem; background: url("{{ asset('images/watermark-light.png') }}") no-repeat center / contain; opacity: .22; pointer-events: none; }
.final h2 { position: relative; font: 800 clamp(2.2rem, 5.4vw, 4rem)/1 var(--display); letter-spacing: -.045em; margin: 0 0 1rem; }
.final p { position: relative; font-size: 1.15rem; color: #fff3e8; margin: 0 auto 2rem; max-width: 34rem; }
.final .cta { position: relative; justify-content: center; }

footer { background: var(--navy-950); color: #8a9ab8; padding: 3rem 0 2.5rem; font-size: .9rem; }
footer .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1.5rem; align-items: center; }
footer a { color: #cbd5e1; text-decoration: none; }
footer a:hover { color: #fff; }
footer nav { display: flex; gap: 1.6rem; flex-wrap: wrap; }
footer .legal small { display: block; margin-top: .2rem; font-size: .8rem; color: #6f80a0; }
footer .legal a.maker { color: #fdba74; font-weight: 700; text-decoration: underline; text-decoration-color: rgb(253 186 116 / .4); text-underline-offset: 3px; }
footer .legal a.maker:hover { color: #fff; text-decoration-color: currentColor; }

.fab { position: fixed; right: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom)); z-index: 60; display: none; width: 3.8rem; height: 3.8rem; border-radius: 50%; background: #25d366; color: #04260f; box-shadow: 0 16px 30px -10px rgb(0 0 0 / .5); place-items: center; }
.fab svg { width: 1.9rem; height: 1.9rem; }
@media (max-width: 720px) { .fab { display: grid; } }

.reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s var(--ease), transform .8s var(--ease); transition-delay: var(--d, 0s); }
.reveal.in { opacity: 1; transform: none; }
</style>
</head>
<body>

<header class="top" id="top">
    <div class="wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ $name }} home">
            <img src="{{ asset('images/chilimbitso-mark.png') }}" alt="" width="44" height="44">
            <span><b>{{ $short }}</b>@if ($tagline)<small>{{ $tagline }}</small>@endif</span>
        </a>
        <nav class="nav" aria-label="Main">
            <a class="link" href="#loans">Loans</a>
            <a class="link" href="#calculator">Calculator</a>
            <a class="link" href="#how">How it works</a>
            <a class="link" href="#faq">Questions</a>
            @if ($home)
                <a class="btn btn-primary" href="{{ $home }}">Open my account</a>
            @else
                <a class="btn btn-glass" href="{{ url('/borrower/login') }}">Sign in</a>
                <a class="btn btn-primary" href="{{ $applyHref }}" @if ($waHello) target="_blank" rel="noopener" @endif>Apply now</a>
            @endif
        </nav>
    </div>
</header>

<main>
<section class="hero">
    <div class="wrap">
        <div>
            <span class="kick"><b>{{ $short }}</b> Loans for people who work for it</span>
            <h1><span>Grow today.</span><span class="hl">Pay as you earn.</span></h1>
            <p class="lead">Money for your <b>stall</b>, your <b>farm</b>, your <b>shop</b> or the month ahead, repaid daily, weekly or monthly, the way your money comes in. <b>Every kwacha is agreed in writing before you sign.</b></p>
            <div class="cta">
                @if ($waHello)
                    <a class="btn btn-wa" href="{{ $waHello }}" target="_blank" rel="noopener">{!! $i['wa'] !!} Apply on WhatsApp</a>
                @elseif ($telHref)
                    <a class="btn btn-primary" href="{{ $telHref }}">Call to apply</a>
                @endif
                <a class="btn btn-glass" href="#calculator">Work out my repayments {!! $i['arrow'] !!}</a>
            </div>
            @if ($products->isNotEmpty())
            <div class="facts">
                <div class="fact"><strong>Up to {{ $k($maxAmount) }}</strong><span>depending on the loan</span></div>
                <div class="fact"><strong>{{ $products->count() }} {{ $products->count() === 1 ? 'loan' : 'loans' }}</strong><span>for traders, workers, farmers and businesses</span></div>
                <div class="fact"><strong>MoMo &amp; cash</strong><span>MTN, Airtel or at the branch</span></div>
            </div>
            @endif
        </div>

        @if ($example)
        <div class="stage" aria-hidden="true">
            <div class="phone">
                <div class="screen">
                    <div class="notch"></div>
                    <div class="app-head">
                        <div class="row"><img src="{{ asset('images/chilimbitso-mark.png') }}" alt=""><small>My loan</small></div>
                        <h4>{{ $example['product'] }}</h4>
                        <small>{{ $k($example['amount']) }} borrowed</small>
                    </div>
                    <div class="bal">
                        <div class="lbl">Left to pay</div>
                        <div class="amt">{{ $k2($example['left']) }}</div>
                        <div class="bar"><i style="width: {{ $example['pct'] }}%"></i></div>
                        <div class="meta"><span>{{ $example['paid'] }} of {{ $example['payments'] }} paid</span><span>{{ $example['pct'] }}%</span></div>
                    </div>
                    <div class="next">
                        <div><small>Next payment</small><b>{{ $k2($example['each']) }}</b></div>
                        <span class="pay">Pay now</span>
                    </div>
                    <div class="list">
                        <div><i class="t-orange">{!! $i['receipt'] !!}</i><span><b>Payment received</b>MTN MoMo</span><em>{{ $k2($example['each']) }}</em></div>
                        <div><i class="t-orange">{!! $i['receipt'] !!}</i><span><b>Payment received</b>Airtel Money</span><em>{{ $k2($example['each']) }}</em></div>
                        <div><i class="t-violet">{!! $i['pen'] !!}</i><span><b>Agreement signed</b>Copy in your account</span><em>✓</em></div>
                    </div>
                </div>
            </div>
            <div class="float f1"><span class="tile t-green">{!! $i['check'] !!}</span><span><b>Loan approved</b><small>{{ $k($example['amount']) }} · {{ $example['product'] }}</small></span></div>
            <div class="float f2"><span class="tile t-orange">{!! $i['receipt'] !!}</span><span><b>Receipt sent</b><small>{{ $k2($example['each']) }} paid by MoMo</small></span></div>
            <div class="float f3"><span class="tile t-violet">{!! $i['pen'] !!}</span><span><b>Agreement signed</b><small>You keep a copy</small></span></div>
            <div class="float f4"><span class="tile t-blue">{!! $i['bell'] !!}</span><span><b>Friendly reminder</b><small>Payment due tomorrow</small></span></div>
        </div>
        @endif
    </div>
</section>

<div class="pillars">
    <div class="wrap">
        <div class="pillar"><span class="tile t-orange">{!! $i['doc'] !!}</span><div><h3>Clear terms</h3><p>Every payment and the full total are written into your agreement before you sign.</p></div></div>
        <div class="pillar"><span class="tile t-blue">{!! $i['phone'] !!}</span><div><h3>Pay your way</h3><p>MTN MoMo, Airtel Money, bank or cash, daily, weekly or monthly.</p></div></div>
        <div class="pillar"><span class="tile t-green">{!! $i['receipt'] !!}</span><div><h3>Receipt every time</h3><p>Every payment is recorded, and you can see your balance in your account.</p></div></div>
    </div>
</div>

@if ($products->isNotEmpty())
<section class="block" id="loans">
    <div class="wrap">
        <div class="head reveal">
            <span class="eyebrow">Our loans</span>
            <h2 class="title">A loan for <span class="hl">the way you earn.</span></h2>
            <p>Pay daily from the market, monthly from your salary, or after the harvest. Pick the one that fits how your money comes in.</p>
        </div>
        <div class="loans">
            @foreach ($products as $n => $p)
                @php $a = $accents[$n % count($accents)]; @endphp
                <article class="loan reveal" style="--grad: var(--t-{{ $a }}); --d: {{ $n * .08 }}s">
                    <div class="top-row"><span class="tile t-{{ $a }}">{!! $iconFor($p) !!}</span><span class="chip">Paid {{ strtolower($p['frequency']) }}</span></div>
                    <h3>{{ $p['name'] }}</h3>
                    @if ($p['description'])<p>{{ $p['description'] }}</p>@endif
                    <div class="upto">Borrow up to<strong>{{ $k($p['max']) }}</strong></div>
                    <ul>
                        <li>{!! $i['tick'] !!} From {{ $k($p['min']) }}, over {{ $p['minTerm'] === $p['maxTerm'] ? $p['minTerm'] : $p['minTerm'] . '–' . $p['maxTerm'] }} {{ $p['units'] }}</li>
                        <li>{!! $i['tick'] !!} {{ ucfirst($p['pricing']) }}</li>
                        <li>{!! $i['tick'] !!} {{ $p['fee'] > 0 ? rtrim(rtrim(number_format($p['fee'], 2), '0'), '.') . '% processing fee' : 'No processing fee' }}</li>
                        @if ($p['guarantor'] || $p['collateral'])
                            <li>{!! $i['tick'] !!} Needs {{ collect([$p['guarantor'] ? 'a guarantor' : null, $p['collateral'] ? 'collateral' : null])->filter()->implode(' and ') }}</li>
                        @endif
                    </ul>
                    <a class="btn btn-dark" href="#calculator" data-pick="{{ $n }}">See my repayments {!! $i['arrow'] !!}</a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="block dark" id="how">
    <div class="wrap">
        <div class="head center reveal">
            <span class="eyebrow">How it works</span>
            <h2 class="title">From hello to <span class="hl">money in hand.</span></h2>
            <p>Five clear steps. You always know where your application is and what happens next.</p>
        </div>
        <div class="chain">
            <div class="link-step reveal" style="--d:0s"><span class="tile t-orange">{!! $i['chat'] !!}</span><div><h3>Apply</h3><p>Message us on WhatsApp, call, or walk into a branch.</p></div></div>
            <div class="link-step reveal" style="--d:.08s"><span class="tile t-pink">{!! $i['search'] !!}</span><div><h3>Assessed</h3><p>Your loan officer visits, checks your documents and your business.</p></div></div>
            <div class="link-step reveal" style="--d:.16s"><span class="tile t-violet">{!! $i['check'] !!}</span><div><h3>Approved</h3><p>A credit manager approves an amount you can manage.</p></div></div>
            <div class="link-step reveal" style="--d:.24s"><span class="tile t-blue">{!! $i['pen'] !!}</span><div><h3>Signed</h3><p>We explain every term. You, your guarantor and our official sign.</p></div></div>
            <div class="link-step reveal" style="--d:.32s"><span class="tile t-green">{!! $i['cash'] !!}</span><div><h3>Paid out</h3><p>The money goes to your MoMo or is paid in cash. Repay and get receipts.</p></div></div>
        </div>
    </div>
</section>

@if ($first)
<section class="block" id="calculator">
    <div class="wrap calc-wrap">
        <div class="reveal">
            <span class="eyebrow">Repayment calculator</span>
            <h2 class="title">Know your numbers <span class="hl">before you sign.</span></h2>
            <p style="color:var(--muted);font-size:1.12rem;margin:0">Choose a loan, set the amount and how long you need. These figures come from the same system we use to write your agreement.</p>
            <ul class="ticks">
                <li><i>{!! $i['tick'] !!}</i> Every charge shown upfront</li>
                <li><i>{!! $i['tick'] !!}</i> Clear your loan early whenever you like</li>
                <li><i>{!! $i['tick'] !!}</i> Apply for exactly these figures in one tap</li>
            </ul>
        </div>
        <div class="calc reveal" style="--d:.1s">
            <div class="seg" role="group" aria-label="Choose a loan">
                @foreach ($products as $n => $p)
                    <button type="button" data-product="{{ $n }}" aria-pressed="{{ $n === 0 ? 'true' : 'false' }}">{{ $p['name'] }}</button>
                @endforeach
            </div>
            <div class="field">
                <div class="field-top"><label for="amount">I want to borrow</label><output id="amountOut" for="amount"></output></div>
                <input type="range" id="amount">
                <div class="range-ends"><span id="amountMin"></span><span id="amountMax"></span></div>
            </div>
            <div class="field">
                <div class="field-top"><label for="term">Over</label><output id="termOut" for="term"></output></div>
                <input type="range" id="term">
                <div class="range-ends"><span id="termMin"></span><span id="termMax"></span></div>
            </div>
            <div class="result" id="result" aria-live="polite">
                <div class="lbl">You pay</div>
                <div class="big"><strong id="instalment">K–</strong><span id="per"></span></div>
                <div class="then" id="then" hidden></div>
                <dl>
                    <div><dt>You receive</dt><dd id="received">–</dd></div>
                    <div><dt>Total to repay</dt><dd id="total">–</dd></div>
                    <div><dt>Charges</dt><dd id="cost">–</dd></div>
                </dl>
            </div>
            @if ($waBase)
                <a class="btn btn-wa btn-block" id="applyBtn" href="{{ $waHello }}" target="_blank" rel="noopener">{!! $i['wa'] !!} Apply for this on WhatsApp</a>
            @elseif ($telHref)
                <a class="btn btn-primary btn-block" href="{{ $telHref }}">Call to apply</a>
            @endif
            <p class="fine">A guide, not an offer. Your loan officer confirms the final figures in your agreement.</p>
        </div>
    </div>
</section>
@endif

<section class="block" id="bring" style="padding-top:{{ $first ? '0' : '7rem' }}">
    <div class="wrap split">
        <div>
            <div class="head reveal" style="margin-bottom:2rem">
                <span class="eyebrow">What to bring</span>
                <h2 class="title">Come ready, <span class="hl">leave faster.</span></h2>
                <p>Not every loan needs all of these. Your officer will tell you which ones apply to you.</p>
            </div>
            <div class="docs">
                <div class="reveal"><span class="tile t-orange">{!! $i['doc'] !!}</span> Your NRC</div>
                @foreach (array_values($requirements) as $n => $label)
                    <div class="reveal" style="--d: {{ ($n + 1) * .05 }}s"><span class="tile t-{{ $accents[($n + 1) % count($accents)] }}">{!! $i['tick'] !!}</span> {{ $label }}</div>
                @endforeach
            </div>
        </div>
        <div class="promise reveal">
            <h3>Our promise <span class="hl">to you.</span></h3>
            <ul>
                <li><span class="tile t-orange">{!! $i['doc'] !!}</span><span><b>Everything in writing</b>The amount, every payment and the total you repay are in your agreement before you sign, and you get a copy.</span></li>
                <li><span class="tile t-blue">{!! $i['clock'] !!}</span><span><b>Close your loan any time</b>Pay off early whenever you like. The total stays exactly as agreed, with nothing added.</span></li>
                <li><span class="tile t-violet">{!! $i['bell'] !!}</span><span><b>Reminders before it's due</b>We message you before each payment, so a busy week doesn't become a missed one.</span></li>
                <li><span class="tile t-green">{!! $i['receipt'] !!}</span><span><b>A receipt every time</b>Every kwacha you pay is recorded, and your balance is always in your borrower account.</span></li>
            </ul>
        </div>
    </div>
</section>

<section class="block" id="faq" style="background:#fff;border-block:1px solid var(--line)">
    <div class="wrap">
        <div class="head center reveal">
            <span class="eyebrow">Questions</span>
            <h2 class="title">Straight answers.</h2>
            <p>Taken from our loan agreement, so there are no surprises later.</p>
        </div>
        <div class="faq">
            <details class="reveal" open>
                <summary>Can I pay off my loan early?</summary>
                <div class="ans"><p>Yes, at any time, in one go or in bigger payments. The total you repay stays the same as agreed: closing early doesn't add anything, and it doesn't reduce the charges.</p></div>
            </details>
            <details class="reveal">
                <summary>How do I make my payments?</summary>
                <div class="ans"><p>By MTN MoMo, Airtel Money, bank, or cash at the branch, on the schedule in your agreement (daily, weekly or monthly). You get a receipt for every payment.</p></div>
            </details>
            <details class="reveal">
                <summary>Do I need a guarantor or collateral?</summary>
                <div class="ans"><p>It depends on the loan. {{ $anyGuarantor ? 'Some of our loans need a guarantor and collateral; the loan cards above show which.' : 'Your loan officer will tell you if yours does.' }} Collateral can be electrical appliances, title deeds or a vehicle.</p></div>
            </details>
            <details class="reveal">
                <summary>What happens if I miss a payment?</summary>
                <div class="ans">
                    <p>Talk to us first: changes to your schedule can be agreed. Under the agreement, missing payments for {{ $rules['defaultDays'] }} days or a whole week counts as a default. A default fee of {{ $rules['defaultFee'] }}% is added, the full balance becomes due, and your guarantor becomes responsible.</p>
                    <p>If collateral was pledged it may be collected, and sold to settle the balance if nothing is paid within {{ $rules['saleDays'] }} working days.</p>
                </div>
            </details>
            <details class="reveal">
                <summary>Can I see my loan and agreement online?</summary>
                <div class="ans"><p>Yes. Sign in to your <a href="{{ url('/borrower/login') }}" style="color:var(--orange-600);font-weight:700">borrower account</a> to see your balance, your payments and your signed agreement, which you can download or print.</p></div>
            </details>
        </div>
    </div>
</section>

<section class="block" id="contact">
    <div class="wrap">
        <div class="head reveal">
            <span class="eyebrow">Visit or call</span>
            <h2 class="title">We're <span class="hl">close by.</span></h2>
            <p>Come and see us, or send a message and a loan officer will get back to you.</p>
        </div>
        <div class="contact">
            @foreach ($branches as $n => $b)
                <div class="place reveal" style="--d: {{ $n * .06 }}s"><span class="tile t-{{ $accents[$n % count($accents)] }}">{!! $i['pin'] !!}</span><div><h3>{{ $b->name }}</h3><p>{{ $b->address ?: 'Branch office' }}</p></div></div>
            @endforeach
            @if ($phones)
                <div class="place reveal"><span class="tile t-green">{!! $i['phone'] !!}</span><div><h3>Phone &amp; WhatsApp</h3>@foreach ($phones as $p)<p><a href="tel:{{ preg_replace('/[^\d+]/', '', $p) }}">{{ $p }}</a></p>@endforeach</div></div>
            @endif
            @if ($email)
                <div class="place reveal"><span class="tile t-blue">{!! $i['mail'] !!}</span><div><h3>Email</h3><p><a href="mailto:{{ $email }}">{{ $email }}</a></p></div></div>
            @endif
            @if ($address)
                <div class="place reveal"><span class="tile t-violet">{!! $i['shop'] !!}</span><div><h3>Head office</h3><p>{{ $address }}</p></div></div>
            @endif
        </div>

        <div class="final reveal">
            <h2>Your next step<br>starts with hello.</h2>
            <p>Send us a message now. It takes a minute, and asking costs nothing.</p>
            <div class="cta">
                @if ($waHello)
                    <a class="btn btn-white" href="{{ $waHello }}" target="_blank" rel="noopener">{!! $i['wa'] !!} Apply on WhatsApp</a>
                @endif
                @if ($telHref)
                    <a class="btn btn-glass" href="{{ $telHref }}">Call {{ $tel }}</a>
                @endif
            </div>
        </div>
    </div>
</section>
</main>

<footer>
    <div class="wrap">
        <a class="brand" href="#top">
            <img src="{{ asset('images/chilimbitso-mark.png') }}" alt="" width="40" height="40">
            <span><b>{{ $name }}</b>@if ($tagline)<small>{{ $tagline }}</small>@endif</span>
        </a>
        <nav aria-label="Sign in">
            <a href="{{ url('/borrower/login') }}">Borrower sign in</a>
            <a href="{{ url('/app/login') }}">Staff sign in</a>
        </nav>
        <span class="legal">© {{ now()->year }} {{ $name }}<small>A product by <a class="maker" href="https://upliftserviceszm.com" target="_blank" rel="noopener">Uplift Services Limited</a></small></span>
    </div>
</footer>

@if ($waHello)
    <a class="fab" href="{{ $waHello }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">{!! $i['wa'] !!}</a>
@endif

<script>
(() => {
  const top = document.getElementById('top');
  const solid = () => top.classList.toggle('solid', scrollY > 24);
  solid(); addEventListener('scroll', solid, { passive: true });

  const els = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) { els.forEach((e) => e.classList.add('in')); return; }
  const io = new IntersectionObserver((entries) => entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -6% 0px' });
  els.forEach((e) => io.observe(e));
})();
</script>

@if ($first)
<script>
(() => {
  const products = @json($products);
  const quoteUrl = @json(route('quote'));
  const wa = @json($waBase);
  const lender = @json($name);
  const $ = (id) => document.getElementById(id);
  const amount = $('amount'), term = $('term'), result = $('result'), apply = $('applyBtn');
  const money = (v) => 'K' + Number(v).toLocaleString('en-ZM', { maximumFractionDigits: 0 });
  const money2 = (v) => 'K' + Number(v).toLocaleString('en-ZM', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const per = { Daily: 'a day', Weekly: 'a week', Fortnightly: 'a fortnight', Monthly: 'a month' };
  let current = 0, timer = null, ctrl = null;

  const fill = (el) => el.style.setProperty('--fill', ((el.value - el.min) / (el.max - el.min || 1) * 100) + '%');
  const unit = (p, n) => (+n === 1 ? p.unit : p.units);

  function choose(i) {
    current = i;
    const p = products[i];
    document.querySelectorAll('.seg button').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.product === i)));
    Object.assign(amount, { min: p.min, max: p.max, step: p.step, value: p.startAmount });
    Object.assign(term, { min: p.minTerm, max: p.maxTerm, step: 1, value: p.startTerm });
    term.disabled = p.minTerm === p.maxTerm;
    $('amountMin').textContent = money(p.min); $('amountMax').textContent = money(p.max);
    $('termMin').textContent = p.minTerm + ' ' + unit(p, p.minTerm);
    $('termMax').textContent = p.maxTerm + ' ' + unit(p, p.maxTerm);
    update();
  }

  function update() {
    const p = products[current];
    fill(amount); fill(term);
    $('amountOut').textContent = money(amount.value);
    $('termOut').innerHTML = term.value + '<small>' + unit(p, term.value) + '</small>';
    result.classList.add('loading');
    clearTimeout(timer);
    timer = setTimeout(fetchQuote, 160);
  }

  async function fetchQuote() {
    const p = products[current];
    ctrl?.abort(); ctrl = new AbortController();
    try {
      const r = await fetch(quoteUrl + '?' + new URLSearchParams({ product: p.id, amount: amount.value, term: term.value }), { signal: ctrl.signal, headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error();
      const q = await r.json();
      const balloon = Math.abs(q.last - q.first) > 1;
      $('instalment').textContent = money2(q.first);
      $('per').textContent = (per[p.frequency] || 'each time') + ' · ' + q.payments + ' payment' + (q.payments === 1 ? '' : 's');
      $('then').hidden = !balloon;
      if (balloon) $('then').textContent = 'then ' + money2(q.last) + ' with the last payment';
      $('received').textContent = money(q.received);
      $('total').textContent = money(q.total);
      $('cost').textContent = money(q.cost + q.fee);
      if (apply && wa) {
        apply.href = wa + '?text=' + encodeURIComponent(`Hello ${lender}, I would like to apply for a ${p.name} of ${money(amount.value)} over ${term.value} ${unit(p, term.value)}. My name is `);
      }
    } catch (e) {
      if (e.name !== 'AbortError') $('per').textContent = 'Could not load the figures. Please try again.';
    } finally {
      result.classList.remove('loading');
    }
  }

  document.querySelectorAll('.seg button').forEach((b) => b.addEventListener('click', () => choose(+b.dataset.product)));
  document.querySelectorAll('[data-pick]').forEach((a) => a.addEventListener('click', () => choose(+a.dataset.pick)));
  amount.addEventListener('input', update);
  term.addEventListener('input', update);
  choose(0);
})();
</script>
@endif
</body>
</html>
