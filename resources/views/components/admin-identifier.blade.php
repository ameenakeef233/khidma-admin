@props(['value', 'field' => 'id'])
@php
    $text = is_scalar($value) ? (string) $value : '';
    $identifierField = $field === 'id' || str_ends_with($field, '_id');
    $isUuid = $identifierField && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $text);
@endphp
@if($isUuid)
    <span class="inline-flex max-w-full items-center gap-1 whitespace-nowrap" title="{{ $text }}">
        <span aria-label="ID {{ $text }}">{{ substr($text, 0, 8) }}…{{ substr($text, -4) }}</span>
        <button type="button" class="text-gray-500 hover:text-blue-600 focus-visible:outline focus-visible:outline-2 rounded"
            data-full-id="{{ $text }}" aria-label="Copy full ID {{ $text }}" title="Copy full ID"
            onclick="copyAdminIdentifier(this, event)">⧉</button>
    </span>
@else
    {{ $value ?? '-' }}
@endif
