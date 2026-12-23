{{-- Einzelheiten eines Protokolleintrags / Details of a log entry --}}
@if($log->details)
    <dl class="log-details">
        @foreach($log->details as $k => $v)
            <div><dt>{{ $k }}</dt><dd>{{ is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE) }}</dd></div>
        @endforeach
    </dl>
@endif
