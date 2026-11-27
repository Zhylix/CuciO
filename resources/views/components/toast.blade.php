<div x-data="{
        toasts: [],
        add(variant, message) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, variant: variant || 'info', message });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-init="
        @if(session('success')) add('success', @js(session('success'))); @endif
        @if(session('error')) add('danger', @js(session('error'))); @endif
        @if(session('warning')) add('warning', @js(session('warning'))); @endif
        @if(session('info')) add('info', @js(session('info'))); @endif
    "
    x-on:toast.window="add($event.detail.variant || 'info', $event.detail.message)"
    class="fixed bottom-20 lg:bottom-5 inset-x-4 sm:inset-x-auto sm:right-5 z-50 flex flex-col gap-2.5 sm:max-w-sm sm:w-full pointer-events-none print:hidden">

    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 translate-y-2"
             class="pointer-events-auto rounded-xl border px-4 py-3 text-sm shadow-lg flex items-start gap-3"
             :class="{
                'bg-emerald-50 border-emerald-200 text-emerald-900': toast.variant === 'success',
                'bg-rose-50 border-rose-200 text-rose-900': toast.variant === 'danger',
                'bg-amber-50 border-amber-300 text-amber-900': toast.variant === 'warning',
                'bg-sky-50 border-sky-200 text-sky-900': toast.variant === 'info',
             }">
            <span class="flex-1 text-xs sm:text-sm font-medium" x-text="toast.message"></span>
            <button type="button" @click="remove(toast.id)" class="shrink-0 p-0.5 rounded opacity-60 hover:opacity-100 transition cursor-pointer" aria-label="Close">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>
