<nav class="fixed z-50 w-full bg-white border-b border-gray-200 sm:py-2 dark:bg-gray-800 dark:border-gray-700">
    <div class="container py-3 mx-auto">
        <div class="flex items-center justify-between">
            <div class="flex items-center justify-start">

            </div>

            <div>
                <div class="mr-6 sm:flex sm:ml-6">
                    <ul class="flex space-x-8">
                        <li>
                            <a href="{{ route('login') }}" class="text-sm font-medium text-gray-700 hover:text-primary-700 dark:text-gray-400 dark:hover:text-primary-500" aria-current="page">{{ __("Login") }}</a>
                        </li>
                        @if (Route::has('register'))
                        <li>
                            <a href="{{ route('register') }}" class="text-sm font-medium text-gray-700 hover:text-primary-700 dark:text-gray-400 dark:hover:text-primary-500" aria-current="page">{{ __("Register") }}</a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="hidden sm:hidden" id="mobile-menu">
        <ul class="pt-2">
            <li>
                <a href="{{ route('login') }}" class="block px-3 py-2 text-base font-normal text-gray-600 border-b border-gray-100 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-900 dark:border-gray-700 dark:hover:bg-gray-700 dark:text-gray-400 dark:hover:text-white">{{ __("Login") }}</a>
            </li>
            @if (Route::has('register'))
            <li>
                <a href="{{ route('register') }}" class="block px-3 py-2 text-base font-normal text-gray-600 border-b border-gray-100 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-900 dark:border-gray-700 dark:hover:bg-gray-700 dark:text-gray-400 dark:hover:text-white">{{ __("Register") }}</a>
            </li>
            @endif
        </ul>
    </div>

</nav>
