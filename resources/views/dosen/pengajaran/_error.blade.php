<div x-cloak x-show="errorMessage" x-ref="feedback" tabindex="-1" role="alert"
     class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
    <span x-text="errorMessage"></span>
    <a x-show="loginRequired" href="{{ route('login') }}" class="font-medium underline">Masuk kembali</a>
    <button x-show="loadFailed && !loginRequired" type="button" @click="window.location.reload()"
            class="font-medium underline">Muat ulang</button>
</div>

@push('scripts')
<script>
    async function pengajaranData(response) {
        if (!response.ok) throw response;
        const result = await response.json();
        if (result.status !== 'success' || !result.data) throw new Error();
        return result.data;
    }

    function pengajaranFeedback() {
        return {
            errorMessage: '',
            loadFailed: false,
            loginRequired: false,
            showError(error, fallback, loading = true) {
                this.loadFailed = loading;
                this.loginRequired = [401, 419].includes(error.status);
                if (this.loginRequired) {
                    this.errorMessage = 'Sesi Anda berakhir. Silakan masuk kembali.';
                } else if (error.status === 403) {
                    this.errorMessage = 'Anda tidak memiliki akses ke data pengajaran ini.';
                } else if (error.status === 404) {
                    this.errorMessage = 'Data pengajaran tidak ditemukan.';
                } else {
                    this.errorMessage = navigator.onLine ? fallback : 'Koneksi terputus. Periksa jaringan Anda dan coba lagi.';
                }
            },
        };
    }
</script>
@endpush
