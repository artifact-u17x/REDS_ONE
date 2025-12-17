<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>REDS</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Styles -->
        @vite(['resources/css/app.css'])
        
    </head>
    <body class="bg-gray-50 dark:bg-gray-900">
        @if (Route::has('login'))
            <livewire:welcome.navigation />
        @endif

        <main class="bg-gray-50 dark:bg-gray-900">

            <div class="container px-4 pt-24 mx-auto md:pt-32 lg:px-0 dark:bg-gray-900">
                <div class="flex justify-center">
                    <h1 class="mb-3 text-6xl font-bold text-red-600 sm:text-6xl sm:leading-none sm:tracking-tight dark:text-white">Garden Advice with REDS</h1>
                </div>

                <div class="flex justify-center">
                    <h2 class="mb-3 text-4xl font-bold text-grey-900 sm:text-4xl sm:leading-none sm:tracking-tight dark:text-white text-center">Reciprocal Environmental Decision Support</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 mt-8 mb-8">
                    <div class="flex justify-center">
                        <div class="mb-6 text-gray-700 dark:text-gray-300 max-w-3xl p-6 rounded-lg border">
                            <p>
                                Earth Advice implements REDS systems. These systems allow land managers such as gardeners and farmers to receive tailored advice that helps them improve their land management to better support nature and human life. REDS is Reciprocal Environmental Decision Support. Reciprocal means that when you use a REDS system to get advice, you are also providing information to scientists that helps them improve future advice. Our first working system is this Garden Advice app.
                            </p>
                        </div>
                    </div>


                </div>

                <!--
                <div class="mt-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
                        <a href="//garden.{{ env('ROUTE_DOMAIN') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-leaf fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Gardening</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Would you like your garden to be a haven for nature? Map your space and run state of the art technology to learn how it uses carbon and is suitable for key species.
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>

                        <a href="{{ route('coming-soon') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-tractor fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Farming</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Some blurb to be thought of which sums up farmREDS in a nutshell
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>

                        <a href="{{ route('coming-soon') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-tree fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Forestry</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Several leading facts about forestryREDS
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>

                        <a href="{{ route('coming-soon') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-water fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Marine</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Several leading facts about marineREDS
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>

                        <a href="{{ route('coming-soon') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-droplet fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Freshwater</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Several leading facts about freshwaterREDS
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>

                        <a href="{{ route('coming-soon') }}" class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                            <div>
                                <div class="h-16 w-16 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                    <i class="fa-solid fa-flask fa-xl"></i>
                                </div>

                                <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">REDS for Science</h2>

                                <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                    Several leading facts about scienceREDS
                                </p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="self-center shrink-0 stroke-red-600 w-6 h-6 mx-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                            </svg>
                        </a>


                    </div>
                </div>
-->

            </div>
        </main>
        <footer class="py-12 bg-white xl:py-24 dark:bg-gray-800">
            <div class="container px-4 mx-auto xl:px-0">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 mt-8 mb-8 justify-center">
                    <div class="col-span-2 l-8">
                        <a href="http://localhost:1313/" class="flex mr-4">
                            <span class="self-center text-2xl font-semibold whitespace-nowrap dark:text-white text-red-600 ">REDS</span>
                        </a>
                        <p class="max-w-lg mt-4 text-gray-500 dark:text-gray-400">REDS is the Reciprocal Environmental Decision Support</p>
                    </div>
   <!--
                    <div>
                        <h3 class="mb-6 text-sm font-semibold text-gray-600 uppercase dark:text-white">Help and support</h3>
                        <ul>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">GitHub Repository</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">REDS API</a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="mb-6 text-sm font-semibold text-gray-600 uppercase dark:text-white">Follow us</h3>
                        <ul>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">Github</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">Twitter</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">Facebook</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">LinkedIn</a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="mb-6 text-sm font-semibold text-gray-600 uppercase dark:text-white">Legal</h3>
                        <ul>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">Privacy Policy</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" target="_blank" rel="noreferrer" class="font-normal text-gray-600 hover:underline dark:text-gray-400">Terms &amp; Conditions</a>
                            </li>
                            <li class="mb-4">
                                <a href="#" class="font-normal text-gray-600 hover:underline dark:text-gray-400">EULA</a>
                            </li>
                        </ul>
                    </div>
-->
                </div>
                <hr class="my-8 border-gray-200 lg:my-12 dark:border-gray-700">
                <span class="block text-center text-gray-600 dark:text-gray-400">© <span id="currentYear">2025</span> All Rights Reserved.</span>
            </div>
        </footer>

        <!-- Scripts -->
        @vite(['resources/js/app.js'])
        <script src="https://kit.fontawesome.com/3f27cd0d78.js" crossorigin="anonymous"></script>
    </body>
</html>
