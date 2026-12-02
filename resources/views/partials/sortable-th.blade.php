@php
    $currentSort = $filters['sort'] ?? $defaultSort;
    $currentDirection = $filters['direction'] ?? $defaultDirection;
    $isActive = $currentSort === $column;
    $nextDirection = $isActive
        ? ($currentDirection === 'asc' ? 'desc' : 'asc')
        : 'asc';
    $icon = $isActive
        ? ($currentDirection === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill')
        : 'bi-arrow-down-up';
    $url = route($route, array_merge(\Illuminate\Support\Arr::except($filters, ['page']), ['sort' => $column, 'direction' => $nextDirection]));
@endphp
<th class="{{ $class ?? '' }}" @if ($isActive) aria-sort="{{ $currentDirection === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="text-reset text-decoration-none d-inline-flex align-items-center gap-1">
        <span>{{ $label }}</span>
        <i class="bi {{ $icon }} small {{ $isActive ? 'text-primary' : 'text-body-secondary' }}" aria-hidden="true"></i>
    </a>
</th>
