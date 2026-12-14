<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('code') · @yield('title') — KostKita</title>
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
  <div class="err">
    <div>
      <div class="code">@yield('code')</div>
      <h1 style="font-size:1.8rem">@yield('title')</h1>
      <p class="muted" style="max-width:420px;margin-inline:auto">@hasSection('message')@yield('message')@endif</p>
      <p style="margin-top:1.5rem"><a class="btn btn-primary" href="/">Kembali ke beranda</a></p>
    </div>
  </div>
</body>
</html>
