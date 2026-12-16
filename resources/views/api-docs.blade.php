<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumentasi API SIKAP{{ $kel2 ? ' · Kelompok 2' : ($kel3 ? ' · Kelompok 3' : '') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.18.2/swagger-ui.css">
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.18.2/swagger-ui-bundle.js"></script>
    <script>
        window.ui = SwaggerUIBundle({
            url: @json(route(
                $kel2 ? 'api.docs.kel2.spec' : ($kel3 ? 'api.docs.kel3.spec' : 'api.docs.spec'),
                [],
                false
            )),
            dom_id: '#swagger-ui',
            @if ($kel3)
            requestInterceptor(request) {
                if (new URL(request.url, location.href).origin === location.origin) {
                    request.headers['X-CSRF-TOKEN'] = @json(csrf_token());
                    // PHP parses multipart uploads on POST. Laravel restores PATCH from _method.
                    if (request.method === 'PATCH' && request.body instanceof FormData) {
                        request.body.set('_method', 'PATCH');
                        request.method = 'POST';
                    }
                }
                return request;
            },
            @endif
            deepLinking: true,
            persistAuthorization: true,
            tryItOutEnabled: true,
        });
    </script>
</body>
</html>
