<div x-data="{
        open: false,
        message: '',
        targetForm: null,
        init() {
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (form && form.dataset && form.dataset.confirm && !form.dataset.confirmed) {
                    e.preventDefault();
                    this.targetForm = form;
                    this.message = form.dataset.confirm;
                    this.open = true;
                }
            });
        },
        proceed() {
            if (this.targetForm) {
                this.targetForm.dataset.confirmed = 'true';
                this.targetForm.submit();
            }
            this.open = false;
        },
        cancel() {
            this.open = false;
            this.targetForm = null;
        }
     }"
     x-on:keydown.escape.window="cancel()"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto p-0 sm:p-4 flex items-end sm:items-center justify-center print:hidden"
     role="dialog"
     aria-modal="true">

    <div x-show="open"
         x-transition.opacity.duration.150ms
         @click="cancel()"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

    <div x-show="open"
         x-transition:enter="ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         class="relative w-full sm:max-w-sm bg-surface rounded-t-2xl sm:rounded-2xl border border-slate-200/80 shadow-xl p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto safe-bottom-bar">
        <div class="flex items-start gap-3">
            <div class="h-10 w-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <x-icon name="exclamation-triangle" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-slate-900">{{ __('app.confirm_action') ?? 'Konfirmasi Tindakan' }}</h3>
                <p class="text-sm text-slate-600 mt-1" x-text="message"></p>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 pt-2">
            <x-button type="button" variant="secondary" size="sm" class="w-full sm:w-auto" @click="cancel()">{{ __('app.cancel') }}</x-button>
            <x-button type="button" variant="danger" size="sm" class="w-full sm:w-auto" @click="proceed()">{{ __('app.delete') }}</x-button>
        </div>
    </div>
</div>
