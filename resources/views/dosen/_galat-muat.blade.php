<div x-show="galatMuat" x-cloak role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
    <span x-text="galatMuat"></span>
    <button type="button" @click="{{ $aksi }}" :disabled="loading" class="ml-2 font-medium underline">Coba lagi</button>
</div>
