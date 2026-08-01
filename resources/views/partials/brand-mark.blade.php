@php($markSize = $size ?? 40)
<span class="mark" style="--mark-size: {{ $markSize }}px" aria-hidden="true">
    <svg viewBox="0 0 64 64" fill="none" focusable="false">
        <path d="M32 8L49 25L41 30L32 19L23 30L15 25L32 8Z" fill="#A31F45"/>
        <path d="M18 28L30 43L32 56L12 36C8 32 9 26 14 23L18 28Z" fill="#16756A"/>
        <path d="M46 28L34 43L32 56L52 36C56 32 55 26 50 23L46 28Z" fill="#16756A"/>
        <path d="M32 20L36 45L32 52L28 45L32 20Z" fill="#FFFFFF"/>
    </svg>
</span>
