@php
    $currentSort = $filters['sort'] ?? $defaultSort;
    $currentDirection = $filters['direction'] ?? $defaultDirection;
    $isActive = $currentSort === $column;
    $nextDirection = $isActive
        ? ($currentDirection === 'asc' ? 'desc' : 'asc')
        : 'asc';
    $icon = $isActive
        ? ($currentDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down')
        : 'bi-arrow-down-up';
    $url = route($route, array_merge($filters, ['sort' => $column, 'direction' => $nextDirection]));
@endphp
<th class="{{ $class ?? '' }}">
    <a href="{{ $url }}" class="text-reset text-decoration-none d-inline-flex align-items-center gap-1">
        <span>{{ $label }}</span>
        <i class="bi {{ $icon }} small {{ $isActive ? 'text-primary' : 'text-body-secondary' }}"></i>
    </a>
</th>
