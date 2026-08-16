@php
    $mapStatePath = $getStatePath();
    $statePrefix = \Illuminate\Support\Str::beforeLast($mapStatePath, '.');
    $latitudePath = $statePrefix.'.latitude';
    $longitudePath = $statePrefix.'.longitude';
    $addressPath = $statePrefix.'.address';
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="branchMapPicker({
            mapStatePath: @js($mapStatePath),
            latitudePath: @js($latitudePath),
            longitudePath: @js($longitudePath),
            addressPath: @js($addressPath),
            searchUrl: @js(route('admin.map.search')),
            reverseUrl: @js(route('admin.map.reverse')),
        })"
        x-init="init()"
        class="branch-map-picker"
        dir="rtl"
    >
        <div class="branch-map-search">
            <label class="text-sm font-semibold">اكتب اسم الجامعة</label>
            <p class="mt-1 text-xs text-gray-500">مثال: جامعة طيبة. ستظهر لك الخيارات تلقائيًا، اختر الجامعة الصحيحة فقط.</p>
            <div class="branch-map-row">
                <div class="relative flex-1">
                    <input
                        x-model="query"
                        x-on:input.debounce.600ms="search()"
                        x-on:keydown.enter.prevent="selectHighlightedOrSearch()"
                        x-on:keydown.arrow-down.prevent="moveHighlight(1)"
                        x-on:keydown.arrow-up.prevent="moveHighlight(-1)"
                        type="search"
                        autocomplete="off"
                        class="branch-map-input"
                        placeholder="اكتب اسم الجامعة هنا..."
                    >
                    <span x-show="loading" class="absolute inset-y-0 left-3 flex items-center text-xs">جاري البحث...</span>
                </div>
                <button type="button" x-on:click="search()" x-bind:disabled="loading || query.trim().length < 3" class="branch-map-button">إظهار الخيارات</button>
            </div>
        </div>

        <div x-show="results.length" x-cloak class="branch-map-results">
            <div class="px-3 py-2 text-sm font-semibold">اختر الجامعة الصحيحة من النتائج</div>
            <template x-for="(result, index) in results" :key="result.id">
                <button type="button" x-on:click="selectResult(result)" x-on:mouseenter="highlightedIndex = index" class="branch-map-result">
                    <span class="block text-sm font-semibold" x-text="result.name"></span>
                    <span class="mt-1 block text-xs" x-text="result.details"></span>
                    <span class="mt-2 block text-xs font-semibold">اضغط لاختيار هذا الموقع</span>
                </button>
            </template>
        </div>

        <p x-show="message" x-cloak x-text="message" class="rounded-lg px-3 py-2 text-sm font-medium"></p>

        <div wire:ignore class="branch-map-canvas-wrap">
            <div x-ref="map" class="branch-map-canvas"></div>
            <div x-show="mapLoading" class="branch-map-status">جاري تحميل الخريطة...</div>
            <div x-show="mapError" x-text="mapError" class="branch-map-status"></div>
        </div>

        <p class="text-xs text-gray-500">
            بعد اختيار نتيجة البحث يمكنك الضغط على الخريطة أو سحب العلامة حتى بوابة الفرع بالضبط. العنوان والإحداثيات تُحفظ تلقائيًا.
        </p>
    </div>
</x-dynamic-component>
