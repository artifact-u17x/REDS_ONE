<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Styles -->
        @stack('page-styles')
        @vite(['resources/css/app.css'])

    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            <livewire:layout.navigation />

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>


        </div>

        <script>

            /* Globals for client side */
            window.BASE_URL = "{{ url('') }}";
            window.CURRENT_URL = "{{ Request::url() }}";
            window.USER = null;
            @if (Auth::user())
                window.USER = {
                    type: "{{ Auth::user()->type }}"
                };
            @endif

        </script>

        @vite(['resources/js/app.js'])
        @stack('page-scripts')

    </body>
</html>
