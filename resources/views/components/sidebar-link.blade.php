@props([
    'href' => null,
    'label',
    'active' => false,
    'method' => null,
    'disabled' => false,
])

<?php
$textColors = match (true) {
    $disabled => 'text-white/40',
    $active => 'text-white font-semibold',
    default => 'text-[#C7D2FE]',
};
$backgrounds = match (true) {
    $disabled => '',
    $active => 'bg-[#4F46E5]',
    default => 'hover:bg-white/8',
};
?>

@if ($method)
    <form method="POST" action="{{ $href }}">
        @csrf
        @method($method)
        <button type="submit"
            class="sidebar-link block w-full p-[9px_12px] rounded-[8px] text-left text-start transition-colors text-[14px] no-underline appearance-none border-none bg-transparent cursor-pointer {{ $backgrounds }} {{ $textColors }} {{ $disabled ? 'opacity-50' : '' }}"
            {{ $disabled ? 'disabled' : '' }}>
            {{ $label }}
        </button>
    </form>
@else
    <a href="{{ $href }}"
        class="sidebar-link block w-full p-[9px_12px] rounded-[8px] text-left text-start transition-colors text-[14px] no-underline {{ $backgrounds }} {{ $textColors }}">
        {{ $label }}
    </a>
@endif
