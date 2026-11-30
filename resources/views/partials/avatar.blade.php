@php($size = $size ?? 32)

<span class="avatar-circle"
    style="width: {{ $size }}px; height: {{ $size }}px; background-color: #{{ $user->avatarColor() }}; font-size: {{ round($size * 0.45) }}px;">
    {{ $user->avatarInitial() }}
    <img src="{{ $user->avatarUrl($size * 2) }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
</span>
