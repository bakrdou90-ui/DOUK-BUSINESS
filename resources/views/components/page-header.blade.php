@props(['title', 'subtitle' => null])
<div class="page-header">
    <div>
        <h2>{{ $title }}</h2>
        @if ($subtitle)<p class="text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if (trim($slot))<div class="page-actions">{{ $slot }}</div>@endif
</div>
