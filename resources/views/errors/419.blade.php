<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sesión expirada</title>
    <script>
        window.location.href = '{{ route('login') }}';
    </script>
</head>
<body>
    <h1>Sesión expirada</h1>
    <p>Redirigiendo al login...</p>
</body>
</html>