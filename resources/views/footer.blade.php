
<footer class="bg-gray-800">
    <div class="max-w-[theme(screens.xl)] mx-auto py-12 px-4 sm:px-6 lg:py-16 lg:px-8">
        <div class="pb-8 xl:grid xl:grid-cols-5 xl:gap-8">
            <div class="grid grid-cols-2 gap-8 xl:col-span-4">
                <div class="md:grid md:grid-cols-2 md:gap-8">
                    <div>
                        <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase">
                            @lang('static_pages.footer.get_in_touch')
                        </h4>
                        <ul class="mt-4 space-y-4">
                            <li>
                                <a href="{{route('contact.index')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.contact_me')
                                </a>
                            </li>
                            <li>
                                <a href="{{route('testimonials.create')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.become_a_testimonial')
                                </a>
                            </li>
                            <li>
                                {{-- Works once WHATSAPP_NUMBER is set in .env (see WhatsAppController) --}}
                                <a href="{{ route('whatsapp') }}" rel="nofollow" class="inline-flex items-center gap-2 rounded-md bg-[#25D366] px-3 py-2 text-sm font-medium text-white hover:bg-[#1ebe5a] transition ease-in-out duration-150">
                                    {{-- WhatsApp icon: Font Awesome Free 5.15.4, CC BY 4.0 --}}
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
                                    @lang('static_pages.footer.whatsapp')
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-12 md:mt-0">
                        <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase">
                            @lang('static_pages.footer.services')
                        </h4>
                        <ul class="mt-4 space-y-4">
                            {{-- "Prenota un trattamento - old": the previous booking page, hidden (the page still exists).
                            <li>
                                <a href="{{route('bookATreatment.createOld')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.get_a_treatment_old')
                                </a>
                            </li>
                            --}}
                            <li>
                                <a href="{{route('bookATreatment.create')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.get_a_treatment')
                                </a>
                            </li>
                            {{--<li>
                                <a href="{{route('intakeForm.create')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.intake_form')
                                </a>
                            </li>--}}
                        </ul>
                    </div>
                </div>
                <div class="md:grid md:grid-cols-2 md:gap-8">
                    <div>
                        <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase">
                            @lang('static_pages.footer.pages')
                        </h4>
                        <ul class="mt-4 space-y-4">
                            <li>
                                <a href="{{route('staticPages.aboutMe')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.about_me')
                                </a>
                            </li>
                            <li>
                                <a href="{{route('staticPages.physiotherapy')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.physiotherapy')
                                </a>
                            </li>
                            <li>
                                <a href="{{route('staticPages.contactImprovisation')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.contact_improvisation')
                                </a>
                            </li>
                            <li>
                                <a href="{{route('events.next')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.events')
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-12 md:mt-0">
                        <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase">
                            @lang('static_pages.footer.research')
                        </h4>
                        <ul class="mt-4 space-y-4">
                            <li>
                                <a href="{{route('posts.blog')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.blog')
                                </a>
                            </li>
                            <li>
                                <a href="{{route('staticPages.waterContact')}}" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.water_contact')
                                </a>
                            </li>
                            {{--<li>
                                <a href="#" class="text-base leading-6 text-gray-300 hover:text-white">
                                    @lang('static_pages.footer.glossary')
                                </a>
                            </li>--}}
                        </ul>
                        <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase mt-8">
                            @lang('static_pages.footer.other')
                        </h4>
                        <ul class="mt-4 space-y-4">
                            <li>
                                <a href="/posts/privacy-policy" class="text-base leading-6 text-gray-300 hover:text-white">
                                    Privacy policy
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="mt-12 xl:mt-0">
                @include('partials.footer.languageDropdown')
                @include('partials.footer.quoteOfTheDay')
            </div>
        </div>
        <div class="border-t border-gray-700 pt-8 space-y-4 lg:space-y-0 lg:flex lg:items-center lg:justify-between xl:mt-0">
            <div class="space-y-2">
                <h4 class="text-sm leading-5 font-semibold text-gray-400 tracking-wider uppercase">
                    @lang('static_pages.footer.subscribe_to_newsletter')
                </h4>
                <p class="text-base leading-6 text-gray-300">
                    @lang('static_pages.footer.latest_news')
                </p>
            </div>
            <form class="sm:flex sm:max-w-md">
                <label for="emailAddress" class="sr-only">Email address</label>
                <input type="email" id="emailAddress" required class="appearance-none min-w-0 w-full bg-white border border-transparent rounded-md py-2 px-4 text-base leading-6 text-gray-900 placeholder:text-gray-500 focus:outline-none focus:border-blue-300 focus:ring-blue focus:placeholder:text-gray-400 transition duration-150 ease-in-out sm:max-w-xs" placeholder="@lang('static_pages.footer.enter_email')">
                <div class="mt-3 rounded-md sm:mt-0 sm:ml-3 sm:flex-shrink-0">
                    <button type="submit" class="w-full bg-primary-500 border border-transparent rounded-md py-2 px-4 flex items-center justify-center text-base leading-6 font-medium text-white hover:bg-primary-400 focus:outline-none focus:border-primary-600 focus:ring-primary active:bg-primary-600 transition duration-150 ease-in-out">
                        @lang('static_pages.footer.subscribe_button')
                    </button>
                </div>
            </form>
        </div>
        <div class="mt-8 border-t border-gray-700 pt-8 md:flex md:items-center md:justify-between">
            <div class="flex space-x-6 md:order-2">
                <a href="https://www.facebook.com/ilanlevmethodslovenia" target="_blank" class="text-gray-400 hover:text-gray-300">
                    <span class="sr-only">Facebook</span>
                    <svg class="h-6 w-6" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" />
                    </svg>
                </a>
                <a href="https://www.instagram.com/davide__casiraghi/" target="_blank" class="text-gray-400 hover:text-gray-300">
                    <span class="sr-only">Instagram</span>
                    <svg class="h-6 w-6" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" />
                    </svg>
                </a>
                <a href="https://twitter.com/DaveCasiraghi" target="_blank" class="text-gray-400 hover:text-gray-300">
                    <span class="sr-only">Twitter</span>
                    <svg class="h-6 w-6" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84" />
                    </svg>
                </a>
                <a href="https://github.com/davide-casiraghi" target="_blank" class="text-gray-400 hover:text-gray-300">
                    <span class="sr-only">GitHub</span>
                    <svg class="h-6 w-6" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd" />
                    </svg>
                </a>
                <a href="https://open.spotify.com/user/davideoz?si=f8c4c2a64f0c44f9" target="_blank" class="text-gray-400 hover:text-gray-300">
                    <span class="sr-only">Spotify</span>
                    <svg class="h-8 w-8" aria-hidden="true" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm3.669 11.538a.498.498 0 0 1-.686.165c-1.879-1.147-4.243-1.407-7.028-.77a.499.499 0 0 1-.222-.973c3.048-.696 5.662-.397 7.77.892a.5.5 0 0 1 .166.686zm.979-2.178a.624.624 0 0 1-.858.205c-2.15-1.321-5.428-1.704-7.972-.932a.625.625 0 0 1-.362-1.194c2.905-.881 6.517-.454 8.986 1.063a.624.624 0 0 1 .206.858zm.084-2.268C10.154 5.56 5.9 5.419 3.438 6.166a.748.748 0 1 1-.434-1.432c2.825-.857 7.523-.692 10.492 1.07a.747.747 0 1 1-.764 1.288z"/>
                    </svg>
                </a>
            </div>
            <p class="mt-8 text-base leading-6 text-gray-400 md:mt-0 md:order-1">
                @lang('static_pages.footer.copyright')
            </p>
        </div>
    </div>
</footer>
