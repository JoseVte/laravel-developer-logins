@if(count($users) > 0)
    <div class="developer-logins-container mt-4 space-y-3">
        @if($showWarning)
            <div class="rounded-lg bg-amber-50 border border-amber-200 p-3">
                <div class="flex items-start gap-2">
                    <svg class="size-5 text-amber-600 mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                    </svg>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-amber-900">
                            {{ __('developer-logins::auth.warning_title') }}
                        </h3>
                        <p class="mt-1 text-xs text-amber-800">
                            {{ __('developer-logins::auth.warning_message') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-lg bg-red-50 border border-red-200 p-3">
                <p class="text-sm text-red-800">{{ session('error') }}</p>
            </div>
        @endif

        <div class="space-y-2">
            <p class="text-xs font-medium text-gray-700 uppercase tracking-wide">
                {{ __('developer-logins::auth.quick_login') }}
            </p>

            @foreach($users as $label => $credentials)
                <form method="POST" action="{{ route('developer-logins.login-as') }}" class="w-full">
                    @csrf
                    <input type="hidden" name="credentials" value="{{ $credentials }}">
                    <button
                        type="submit"
                        class="w-full px-4 py-2 bg-amber-100 hover:bg-amber-200 active:bg-amber-300 text-amber-900 font-medium text-sm rounded-lg border border-amber-300 transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2"
                    >
                        <span class="flex items-center justify-center gap-2">
                            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 015.25 2h5.5A2.25 2.25 0 0113 4.25v2a.75.75 0 01-1.5 0v-2a.75.75 0 00-.75-.75h-5.5a.75.75 0 00-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 00.75-.75v-2a.75.75 0 011.5 0v2A2.25 2.25 0 0110.75 18h-5.5A2.25 2.25 0 013 15.75V4.25z" clip-rule="evenodd" />
                                <path fill-rule="evenodd" d="M19 10a.75.75 0 00-.75-.75H8.704l1.048-.943a.75.75 0 10-1.004-1.114l-2.5 2.25a.75.75 0 000 1.114l2.5 2.25a.75.75 0 101.004-1.114l-1.048-.943h9.546A.75.75 0 0019 10z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ __('developer-logins::auth.login_as', ['label' => $label, 'credentials' => $credentials]) }}</span>
                        </span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif
