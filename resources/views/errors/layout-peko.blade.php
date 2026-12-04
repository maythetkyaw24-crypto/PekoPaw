{{-- v6: Peko Paw error page (404 / 419 / 500 and, through minimal.blade.php, every other error code).
     Self-contained on purpose: no database, session data or site CSS needed, so it still shows when something is broken. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Peko Paw</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;1,9..144,600&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px 16px;
            font:400 15px/1.65 'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',sans-serif;color:#4A4D3C;
            background:radial-gradient(60% 60% at 0% 0%,#E7F5C3 0%,rgba(231,245,195,0) 60%),radial-gradient(50% 50% at 100% 100%,#D5EF91 0%,rgba(213,239,145,0) 60%),#FAFBF5;overflow-x:hidden}
        .bg{position:fixed;inset:0;pointer-events:none;z-index:0}
        .bg svg{position:absolute;fill:#C2D87E;opacity:.35}
        .card{position:relative;z-index:1;width:min(560px,100%);background:#fff;border-radius:30px;padding:34px 34px 30px;text-align:center;
            box-shadow:0 40px 80px -40px rgba(53,54,40,.45),0 0 0 1px rgba(227,233,207,.9)}
        .logo{display:inline-block;width:150px;margin:0 auto 6px}
        .logo img{width:100%;height:auto;display:block;border-radius:14px;mix-blend-mode:multiply}
        .code{display:flex;align-items:center;justify-content:center;gap:6px;margin:6px 0 2px;font:600 clamp(72px,16vw,112px)/1 'Fraunces',Georgia,serif;color:#6E8E2A;letter-spacing:-.03em}
        .code .paw{width:.82em;height:.82em;display:inline-block;flex:none}
        .code .paw svg{width:100%;height:100%;fill:#C2D87E}
        .code .paw circle{fill:#EDF9D3}
        h1{margin:10px 0 8px;font:600 clamp(24px,4vw,30px)/1.15 'Fraunces',Georgia,serif;color:#14150F;letter-spacing:-.01em}
        h1 em{color:#6E8E2A}
        p{margin:0 auto 22px;max-width:420px;font-size:15px}
        .acts{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
        .btn{display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:0 22px;border-radius:999px;font:700 14px 'Plus Jakarta Sans',system-ui,sans-serif;
            text-decoration:none;cursor:pointer;border:1px solid transparent;transition:transform .15s,box-shadow .15s,background .15s}
        .btn:hover{transform:translateY(-2px)}
        .btn:active{transform:translateY(0) scale(.98)}
        .btn-primary{background:linear-gradient(135deg,#7A9C30 0%,#5A7422 100%);color:#fff;box-shadow:0 12px 24px -12px rgba(78,102,28,.8)}
        .btn-ghost{background:#fff;color:#14150F;border-color:#E3E9CF}
        .btn-ghost:hover{border-color:#C2D87E}
        .btn:focus-visible{outline:3px solid #C2D87E;outline-offset:2px}
        .trail{position:relative;height:26px;margin:18px auto 0;width:min(320px,100%);overflow:hidden}
        .trail i{position:absolute;top:4px;width:16px;height:16px;opacity:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='%23AAB17E'%3E%3Cellipse cx='32' cy='42' rx='14' ry='12'/%3E%3Cellipse cx='14' cy='26' rx='6' ry='8'/%3E%3Cellipse cx='26' cy='15' rx='6' ry='8'/%3E%3Cellipse cx='38' cy='15' rx='6' ry='8'/%3E%3Cellipse cx='50' cy='26' rx='6' ry='8'/%3E%3C/svg%3E") center/contain no-repeat;rotate:90deg}
        .trail i:nth-child(odd){top:12px}
        .foot{position:relative;z-index:1;margin-top:18px;font-size:12px;color:#676B55}
        @media (prefers-reduced-motion:no-preference){
            .card{animation:in .7s cubic-bezier(.22,1,.36,1) backwards}
            .code .paw{animation:bob 2.6s ease-in-out infinite}
            .bg svg{animation:float 8s ease-in-out infinite}
            .bg svg:nth-child(2n){animation-duration:10s;animation-delay:-3s}
            .trail i{animation:step 4.8s linear infinite}
        }
        @media (prefers-reduced-motion:reduce){.trail i{opacity:.6}}
        @keyframes in{from{opacity:0;transform:translateY(18px) scale(.98)}}
        @keyframes bob{0%,100%{translate:0 0;rotate:0deg}50%{translate:0 -8px;rotate:-8deg}}
        @keyframes float{0%,100%{translate:0 0}50%{translate:0 -14px}}
        @keyframes step{0%{opacity:0}4%{opacity:.85}40%{opacity:.85}52%,100%{opacity:0}}
        @media (max-width:520px){.card{padding:26px 20px 24px;border-radius:24px}.btn{flex:1;justify-content:center}}
    </style>
</head>
<body>
<div class="bg" aria-hidden="true">
    @foreach ([[8, 14, -20, 46], [86, 10, 25, 34], [92, 62, -10, 52], [4, 78, 30, 38], [48, 92, 15, 28], [62, 4, -8, 26]] as [$x, $y, $r, $s])
        <svg style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $s }}px;rotate:{{ $r }}deg" viewBox="0 0 64 64"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg>
    @endforeach
</div>
<main class="card">
    <a class="logo" href="{{ url('/') }}" aria-label="Peko Paw home"><img src="{{ asset('images/logo-sm.jpg') }}" alt="Peko Paw" width="420" height="280"></a>
    @php $code = trim($__env->yieldContent('code')); @endphp
    <div class="code" aria-label="Error {{ $code }}">
        @foreach (str_split($code) as $i => $digit)
            @if ($digit === '0' && $i === 1)
                <span class="paw" aria-hidden="true"><svg viewBox="0 0 64 64"><circle cx="32" cy="32" r="32"/><g fill="#6E8E2A" transform="translate(12 12) scale(.62)"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></g></svg></span>
            @else
                <span aria-hidden="true">{{ $digit }}</span>
            @endif
        @endforeach
    </div>
    <h1>@yield('heading')</h1>
    <p>@yield('lead')</p>
    <div class="acts">@yield('actions')</div>
    <div class="trail" aria-hidden="true">@for ($i = 0; $i < 8; $i++)<i style="left:{{ $i * 40 }}px;animation-delay:{{ $i * 0.3 }}s"></i>@endfor</div>
</main>
<p class="foot">Peko Paw · Pet shop, spa and pet hotel</p>
</body>
</html>
