<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 90px 40px 60px 40px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1f2328; line-height: 1.4; }
        header { position: fixed; top: -70px; left: 0; right: 0; height: 50px; border-bottom: 2px solid #1c5cab; }
        header .institution { font-size: 9px; color: #52514e; text-transform: uppercase; letter-spacing: .5px; }
        header .title { font-size: 14px; font-weight: bold; color: #104281; margin-top: 2px; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 24px; font-size: 8px; color: #6b6a66; border-top: 1px solid #d8d7d2; padding-top: 4px; }
        footer .page:after { content: counter(page); }
        h2 { font-size: 12px; color: #104281; margin: 16px 0 6px; border-bottom: 1px solid #d8d7d2; padding-bottom: 3px; }
        h3 { font-size: 10.5px; margin: 10px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; vertical-align: top; text-align: left; }
        table.grid th { background: #eef3fa; color: #1c3d66; font-size: 9px; text-transform: uppercase; border: 1px solid #c9d6e8; }
        table.grid td { border: 1px solid #e0dfda; }
        table.data td.label { width: 22%; color: #52514e; }
        .muted { color: #6b6a66; }
        .right { text-align: right; }
        .center { text-align: center; }
        .small { font-size: 8.5px; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }
        .complies { background: #dcf3dc; color: #0b5e0b; }
        .partial { background: #fdf0d2; color: #7a4f00; }
        .not_complies { background: #fadcdc; color: #8f1f1f; }
        .unrated { background: #ecebe7; color: #52514e; }
        .kpis td { border: 1px solid #e0dfda; text-align: center; padding: 8px 4px; }
        .kpis .value { font-size: 18px; font-weight: bold; }
        .box { border: 1px solid #e0dfda; background: #fafaf8; padding: 8px; }
        .draft { position: fixed; top: 35%; left: 8%; font-size: 60px; color: rgba(208, 59, 59, .12); transform: rotate(-30deg); font-weight: bold; }
        .signatures td { width: 50%; text-align: center; padding-top: 50px; }
        .signatures .line { border-top: 1px solid #1f2328; width: 70%; margin: 0 auto; padding-top: 3px; }
        .page-break { page-break-after: always; }
        ul { margin: 2px 0; padding-left: 14px; }
    </style>
</head>
<body>
    <header>
        <div class="institution">Universidad Católica Sedes Sapientiae · Monitoreo de Aulas Digitales</div>
        <div class="title">@yield('title')</div>
    </header>
    <footer>
        <table>
            <tr>
                <td>Generado el {{ $generatedAt->format('d/m/Y H:i') }} · Sistema de Monitoreo de Aulas Digitales</td>
                <td class="right">Página <span class="page"></span></td>
            </tr>
        </table>
    </footer>

    @yield('content')
</body>
</html>
