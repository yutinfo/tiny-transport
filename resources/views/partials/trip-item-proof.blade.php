@if($item->pod_recipient_name !== null)
    <div class="small mb-1">ผู้รับหลักฐานการส่ง {{ $item->pod_recipient_name }}</div>
@endif

@if($proofRoute)
    <div class="d-flex flex-wrap">
        @foreach(['photo' => 'รูปถ่าย', 'signature' => 'ลายเซ็น'] as $kind => $label)
            @if($item->{'pod_' . $kind . '_path'})
                @php($proofUrl = route($proofRoute, [$item, $kind]))
                <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="mr-2 mb-1 text-center small">
                    <img src="{{ $proofUrl }}" alt="{{ $label }}" title="{{ $label }}" loading="lazy"
                         width="112" height="72" class="d-block border rounded bg-white p-1" style="object-fit: contain;">
                    {{ $label }}
                </a>
            @endif
        @endforeach
    </div>
@endif
