@props([
    'name' => 'image',
    'currentUrl' => null,
    'label' => null,
])

<div x-data="{
    preview: @js($currentUrl),
    removed: false,
    onFileChange(event) {
        const file = event.target.files[0];
        if (!file) return;
        this.removed = false;
        const reader = new FileReader();
        reader.onload = (e) => { this.preview = e.target.result; };
        reader.readAsDataURL(file);
    }
}">
    <label class="block text-xs font-medium text-slate-600 mb-1.5">{{ $label ?? __('app.image') }}</label>
    <div class="flex items-start gap-4">
        <div class="h-20 w-20 rounded-xl border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
            <template x-if="preview && !removed">
                <img :src="preview" alt="Preview" class="h-full w-full object-cover">
            </template>
            <template x-if="!preview || removed">
                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </template>
        </div>

        <div class="flex-1 space-y-1.5">
            <input type="file"
                   name="{{ $name }}"
                   aria-label="{{ $label ?? __('app.image') ?? 'Upload gambar' }}"
                   accept="image/jpeg,image/png,image/webp"
                   @change="onFileChange($event)"
                   class="block w-full min-h-[44px] lg:min-h-0 text-xs text-slate-600 file:mr-3 file:py-2.5 lg:file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer">
            <p class="text-xs text-slate-500">{{ __('app.image_hint') }}</p>

            @if($currentUrl)
                <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 cursor-pointer pt-1">
                    <input type="checkbox" name="remove_image" value="1" x-model="removed" class="rounded border-slate-300 text-rose-600">
                    <span>{{ __('app.remove_image') }}</span>
                </label>
            @endif

            @error($name)
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
