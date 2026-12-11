<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Panduan Penggunaan SIARSIP</title>
    <style>
        @page {
            margin: 20mm 18mm 18mm;
        }

        body {
            color: #1e293b;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5pt;
            line-height: 1.55;
        }

        .masthead {
            border-collapse: collapse;
            margin-bottom: 16px;
            width: 100%;
        }

        .masthead-logo {
            padding-right: 14px;
            vertical-align: middle;
            width: 68px;
        }

        .masthead-logo img {
            display: block;
            height: 58px;
            width: 58px;
        }

        .masthead-copy {
            vertical-align: middle;
        }

        .institution {
            color: #5c0200;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }

        .system-name {
            color: #475569;
            font-size: 9pt;
            margin-top: 3px;
        }

        .eyebrow {
            color: #5c0200;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        h1 {
            color: #0f172a;
            font-size: 22pt;
            line-height: 1.25;
            margin: 5px 0 8px;
        }

        .intro {
            border-bottom: 2px solid #5c0200;
            color: #475569;
            margin-bottom: 17px;
            padding-bottom: 13px;
        }

        .section {
            border-bottom: 1px solid #cbd5e1;
            margin-bottom: 15px;
            padding: 0 0 14px;
            page-break-inside: avoid;
        }

        .section:last-of-type {
            border-bottom: 0;
            margin-bottom: 0;
        }

        .section-heading {
            margin-bottom: 7px;
        }

        .section-number {
            background: #f5eaea;
            border-radius: 4px;
            color: #5c0200;
            display: inline-block;
            font-size: 9pt;
            font-weight: bold;
            margin-right: 7px;
            padding: 3px 6px;
            vertical-align: middle;
        }

        h2 {
            color: #0f172a;
            display: inline;
            font-size: 13pt;
            margin: 0;
            vertical-align: middle;
        }

        .description {
            color: #475569;
            margin: 0 0 8px;
        }

        ol {
            list-style-type: decimal;
            margin: 0;
            padding-left: 22px;
        }

        li {
            margin-bottom: 4px;
            padding-left: 3px;
        }

        li:last-child {
            margin-bottom: 0;
        }

        li::marker {
            color: #5c0200;
            font-weight: bold;
        }

        .footer {
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 8pt;
            margin-top: 20px;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <table class="masthead">
        <tr>
            <td class="masthead-logo">
                <img src="{{ $logoPath }}" alt="Lambang Kementerian Pertahanan Republik Indonesia">
            </td>
            <td class="masthead-copy">
                <div class="institution">Kementerian Pertahanan Republik Indonesia</div>
                <div class="system-name">Sistem Informasi Arsip (SIARSIP)</div>
            </td>
        </tr>
    </table>

    <header class="intro">
        <div class="eyebrow">Petunjuk operasional internal</div>
        <h1>Panduan Penggunaan SIARSIP</h1>
        <div>Langkah utama untuk menelusuri arsip dan mengajukan dokumen. Untuk ketentuan kedinasan, ikuti SOP resmi unit kerja.</div>
    </header>

    @foreach ($guideSections as $index => $section)
        <section class="section">
            <div class="section-heading">
                <span class="section-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <h2>{{ $section['title'] }}</h2>
            </div>
            <p class="description">{{ $section['description'] }}</p>
            <ol>
                @foreach ($section['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
        </section>
    @endforeach

    <footer class="footer">SI-ARSIP · Panduan internal</footer>
</body>
</html>
