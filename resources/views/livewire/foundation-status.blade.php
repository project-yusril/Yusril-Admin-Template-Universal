<section aria-labelledby="foundation-check" class="mt-10 rounded-xl border border-divider bg-surface p-5 sm:p-6">
    <h2 id="foundation-check" class="text-lg font-semibold">Livewire check</h2>
    <p class="mt-1 text-sm text-secondary">Use the button to verify that a request reaches the server and returns.</p>
    <button
        type="button"
        wire:click="toggle"
        wire:loading.attr="disabled"
        wire:target="toggle"
        aria-expanded="{{ $showDetails ? 'true' : 'false' }}"
        aria-controls="foundation-result"
        class="mt-4 min-h-11 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus disabled:opacity-60"
    >{{ $showDetails ? 'Hide result' : 'Check connection' }}</button>
    <p id="foundation-result" class="mt-3 text-sm text-secondary" aria-live="polite">{{ $showDetails ? 'Livewire received a response from Laravel.' : '' }}</p>
</section>
