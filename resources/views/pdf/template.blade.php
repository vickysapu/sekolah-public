<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
@page { margin: 0; }
body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #111; }
.page { position: relative; width: {{ $width }}pt; height: {{ $height - 1 }}pt; overflow: hidden; }
.break { page-break-after: always; }
.bg { position: absolute; top: 0; left: 0; width: {{ $width }}pt; height: {{ $height - 1 }}pt; }
.f { position: absolute; line-height: 1.2; }
table { width: 100%; border-collapse: collapse; }
td { padding: 2pt 0; }
</style></head><body>
@foreach ($pages as $values)
<div class="page {{ $loop->last ? '' : 'break' }}">
    <img class="bg" src="{{ $image }}">
    @foreach ($fields as $f)
    <div class="f" style="left: {{ $f['x'] * $width / 100 }}pt; top: {{ $f['y'] * $height / 100 }}pt; width: {{ $f['w'] * $width / 100 }}pt; font-size: {{ $f['size'] }}pt; text-align: {{ $f['align'] }};">
        @if ($f['key'] === 'table')
            <table>@foreach ($values['table'] as [$subject, $score])<tr><td style="text-align:left">{{ $subject }}</td><td style="text-align:right">{{ $score }}</td></tr>@endforeach</table>
        @else
            {{ $values[$f['key']] ?? '' }}
        @endif
    </div>
    @endforeach
</div>
@endforeach
</body></html>
