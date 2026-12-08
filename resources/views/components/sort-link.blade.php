@props(['column', 'label', 'default' => false])
@php
    $current = request('sort', $default ? $column : null);
    $dir = $current === $column && request('dir', 'asc') === 'asc' ? 'desc' : 'asc';
    $arrow = $current === $column ? (request('dir', 'asc') === 'asc' ? '▲' : '▼') : '';
@endphp
<a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => null]) }}" class="sort-link" aria-label="Trier par {{ mb_strtolower($label) }}">{{ $label }} <span aria-hidden="true">{{ $arrow }}</span></a>
