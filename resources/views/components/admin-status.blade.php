@props(['value'])
@php
    $good = in_array($value, ['approved','paid','processed','completed','available','resolved'], true);
    $bad = in_array($value, ['cancelled','rejected','failed','open_sos'], true);
@endphp
<span data-status="{{ $value }}" class="admin-status {{ $good ? 'is-good' : ($bad ? 'is-danger' : 'is-pending') }}">{{ \App\AdminRecords::label($value) }}</span>
