@props(['specifications'])

@if ($specifications)
    <dl class="piece-detail__specifications">
        @foreach ($specifications as $label => $value)
            <div>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
@endif
