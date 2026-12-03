<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
    .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 12px; }
    .kop .sekolah { font-size: 17px; font-weight: bold; letter-spacing: 1px; }
    .kop .judul { font-size: 13px; font-weight: bold; margin-top: 6px; }
    .kop .sub { font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .identitas td, .kehadiran td { padding: 2px 4px; vertical-align: top; }
    .label { font-weight: bold; width: 18%; }
    .nilai th, .nilai td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
    .nilai th { background: #e8e8e8; }
    .tengah { text-align: center; }
    .catatan { border: 1px solid #333; padding: 8px; margin-bottom: 16px; }
    .catatan .label { margin-bottom: 4px; }
    .ttd td { width: 33.33%; text-align: center; padding-top: 10px; vertical-align: top; }
    .grup { background: #f0f0f0; font-weight: bold; }
    .seksi { font-weight: bold; margin: 4px 0 6px; }
    .garis-tulis { border-bottom: 1px dotted #666; height: 20px; }
    .pisah { page-break-after: always; }
</style>
</head>
<body>
@foreach ($daftarRapor as $rapor)
    @if (! $loop->last)<div class="pisah">@include('_rapor_isi', ['rapor' => $rapor])</div>
    @else @include('_rapor_isi', ['rapor' => $rapor]) @endif
@endforeach
</body>
</html>
