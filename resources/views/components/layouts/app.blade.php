<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career180 LMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @livewireStyles
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow p-4 mb-6">
        <h1 class="text-xl font-bold text-center">🎓 Career180 LMS</h1>
    </nav>

    <main>
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>