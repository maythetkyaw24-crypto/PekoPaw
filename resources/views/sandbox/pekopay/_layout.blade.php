{{-- PekoPay Sandbox – standalone page (the gateway's own website look, not the Peko Paw layout). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Online Payment Gateway (Sandbox)') · PekoPay</title>
    <style>
        :root { --brand:#5b3df5; --brand-d:#4329d6; --ink:#1b1b2f; --muted:#6b6b80; --line:#e6e4f0; --bg:#f4f2fb; --ok:#14935f; --bad:#d23b3b; --warn:#b7791f; }
        * { box-sizing:border-box; }
        body { margin:0; font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Myanmar",sans-serif; color:var(--ink); background:var(--bg); }
        .sandbox-bar { background:#ffb020; color:#3d2a00; text-align:center; font-size:13px; font-weight:600; padding:6px 12px; }
        .wrap { max-width:460px; margin:28px auto; padding:0 14px; }
        .card { background:#fff; border-radius:16px; box-shadow:0 10px 30px rgba(40,20,120,.10); overflow:hidden; }
        .head { background:linear-gradient(135deg,var(--brand),#8a5cf6); color:#fff; padding:18px 22px; }
        .logo { font-weight:800; font-size:20px; letter-spacing:.3px; display:flex; align-items:center; gap:8px; }
        .gw-title { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .gw-tag { font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.35); padding:3px 9px; border-radius:99px; white-space:nowrap; }
        .gw-sub { margin-top:4px; font-size:13px; font-weight:600; opacity:.95; }
        .logo i { width:28px; height:28px; border-radius:8px; background:#fff; color:var(--brand); display:inline-grid; place-items:center; font-style:normal; font-size:15px; }
        .merchant { margin-top:14px; font-size:13px; opacity:.9; }
        .amount { font-size:30px; font-weight:800; margin-top:2px; }
        .desc { font-size:13px; opacity:.9; }
        .body { padding:20px 22px 22px; }
        .meta { display:flex; justify-content:space-between; font-size:12px; color:var(--muted); margin-bottom:14px; gap:8px; flex-wrap:wrap; }
        .tabs { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; margin-bottom:16px; }
        .tabs input { position:absolute; opacity:0; pointer-events:none; }
        .tabs label { border:1.5px solid var(--line); border-radius:10px; padding:9px 4px; text-align:center; font-size:12.5px; font-weight:600; cursor:pointer; color:var(--muted); }
        .tabs label b { display:block; font-size:16px; color:var(--ink); }
        .panel { display:none; }
        #t-card:checked ~ .tabs label[for=t-card], #t-kbzpay:checked ~ .tabs label[for=t-kbzpay],
        #t-wavepay:checked ~ .tabs label[for=t-wavepay], #t-ayapay:checked ~ .tabs label[for=t-ayapay] { border-color:var(--brand); color:var(--brand); background:#f3f0ff; }
        #t-card:checked ~ .p-card, #t-kbzpay:checked ~ .p-kbzpay, #t-wavepay:checked ~ .p-wavepay, #t-ayapay:checked ~ .p-ayapay { display:block; }
        .sr { position:absolute; opacity:0; pointer-events:none; }
        label.f { display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin:10px 0 4px; }
        input.in { width:100%; padding:11px 12px; border:1.5px solid var(--line); border-radius:10px; font:inherit; }
        input.in:focus { outline:none; border-color:var(--brand); box-shadow:0 0 0 3px rgba(91,61,245,.15); }
        .row2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .btn { display:block; width:100%; border:0; border-radius:12px; padding:13px; font:700 15px/1 inherit; cursor:pointer; margin-top:16px; background:var(--brand); color:#fff; text-align:center; text-decoration:none; }
        .btn:hover { background:var(--brand-d); }
        .btn-ghost { background:transparent; color:var(--muted); border:1.5px solid var(--line); margin-top:10px; }
        .btn-ghost:hover { background:#faf9ff; }
        .err { background:#fdecec; color:var(--bad); border-radius:10px; padding:10px 12px; font-size:13.5px; margin-bottom:12px; }
        .hint { background:#f7f6fc; border:1px dashed #cfc8f5; border-radius:10px; padding:10px 12px; font-size:12.5px; color:var(--muted); margin-top:16px; }
        .hint code { background:#ece8ff; color:var(--brand-d); padding:1px 5px; border-radius:5px; font-size:12px; }
        .wallet-note { font-size:13px; color:var(--muted); margin:0 0 4px; }
        .foot { text-align:center; font-size:12px; color:var(--muted); margin:14px 0 30px; }
        .status { text-align:center; padding:8px 0 4px; }
        .status .ic { width:64px; height:64px; border-radius:50%; display:inline-grid; place-items:center; font-size:30px; color:#fff; margin-bottom:10px; }
        .ok { background:var(--ok); } .bad { background:var(--bad); } .warn { background:var(--warn); }
        .spinner { display:inline-block; width:14px; height:14px; border:2px solid #cfc8f5; border-top-color:var(--brand); border-radius:50%; animation:spin .8s linear infinite; vertical-align:-2px; margin-right:6px; }
        @keyframes spin { to { transform:rotate(360deg); } }
        details.dev { margin-top:16px; font-size:12px; color:var(--muted); }
        details.dev pre { background:#1b1b2f; color:#d7d3ff; padding:10px; border-radius:8px; overflow:auto; font-size:11.5px; }
    </style>
</head>
<body>
    <div class="sandbox-bar">SANDBOX MODE – this is a demo payment page. No real money is charged.</div>
    <div class="wrap">
        @yield('content')
        <div class="foot">🔒 Secured by <b>PekoPay</b> Sandbox · Demo gateway for {{ config('shop.brand') }}</div>
    </div>
</body>
</html>
