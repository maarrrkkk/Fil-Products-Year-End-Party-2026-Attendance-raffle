<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:24px}body{font-family:DejaVu Sans,sans-serif;margin:0;font-size:10px;text-align:center}
table{width:100%;table-layout:fixed;border-collapse:collapse;page-break-after:always}table:last-child{page-break-after:auto}
td{height:228px;border:1px dashed #555;vertical-align:middle}img{width:140px;height:140px}.pin{font-size:18px;font-weight:bold}
</style></head><body>
@foreach($pages as $page)<table>
@foreach($page->chunk(3) as $row)<tr>
@foreach($row as $e)<td><img src="data:image/svg+xml;base64,{{ $e->qr }}"><div class="pin">PIN {{ $e->ticket->pin }}</div><div>{{ $e->name }}</div><div>{{ $e->branch }}</div></td>@endforeach
@for($i = $row->count(); $i < 3; $i++)<td></td>@endfor
</tr>@endforeach
</table>@endforeach
</body></html>
