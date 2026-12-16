<script>
    function appendPrestasiValue(formData, key, value) {
        if (value instanceof File) {
            formData.append(key, value);
        } else if (Array.isArray(value)) {
            value.forEach((item, index) => appendPrestasiValue(formData, `${key}[${index}]`, item));
        } else if (value && typeof value === 'object') {
            Object.entries(value).forEach(([name, item]) => appendPrestasiValue(formData, `${key}[${name}]`, item));
        } else if (value !== null && value !== undefined) {
            formData.append(key, String(value));
        }
    }

    async function apiPrestasi(path = '', method = 'GET', data = null) {
        const headers = { Accept: 'application/json' };
        if (method !== 'GET') headers['X-CSRF-TOKEN'] = @js(csrf_token());
        let body = null;
        if (data !== null) {
            body = new FormData();
            Object.entries(data).forEach(([key, value]) => appendPrestasiValue(body, key, value));
            if (method === 'PUT' || method === 'PATCH') {
                body.append('_method', method);
                method = 'POST';
            }
        }
        const response = await fetch('/api/v1/dosen/prestasi' + path, {
            method, headers, credentials: 'same-origin', body
        });
        const result = await response.json();
        if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Gagal mengakses prestasi.');
        return result;
    }
</script>
