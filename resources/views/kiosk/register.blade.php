<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Kiosk Device - FMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Register Kiosk Device</h1>
                <p class="text-gray-600">Set up this tablet as a facility booking kiosk</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-red-600 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            @foreach ($errors->all() as $error)
                                <p class="text-sm text-red-800">{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('kiosk.register.store') }}" class="space-y-6">
                @csrf

                <div>
                    <label for="site_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Site *
                    </label>
                    <select name="site_id" id="site_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">-- Select a site --</option>
                        @foreach($sites as $site)
                            <option value="{{ $site->id }}" {{ old('site_id') == $site->id ? 'selected' : '' }}>
                                {{ $site->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('site_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="location_label" class="block text-sm font-medium text-gray-700 mb-2">
                        Location Label <span class="text-gray-500 text-xs">(Optional)</span>
                    </label>
                    <input type="text" name="location_label" id="location_label" value="{{ old('location_label') }}" placeholder="e.g., 'Near Party Hall', 'Lobby Entrance'" maxlength="100" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"/>
                    <p class="mt-1 text-xs text-gray-500">Help identify this kiosk's physical location</p>
                </div>

                <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 mt-0.5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <div class="text-sm text-emerald-800">
                            <p class="font-semibold mb-1">What happens next:</p>
                            <ul class="list-disc list-inside space-y-1 text-xs">
                                <li>This device will be registered as a kiosk</li>
                                <li>A secure cookie will be set (valid for 1 year)</li>
                                <li>Users can book facilities without logging in</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                    Register This Device
                </button>
            </form>

            @auth
                <div class="mt-6 pt-6 border-t border-gray-200 text-center text-sm text-gray-600">
                    Registering as: <span class="font-medium text-gray-900">{{ Auth::user()->name }}</span>
                </div>
            @endauth
        </div>

        <div class="text-center mt-6 text-sm text-gray-500">
            <p>Need help? Contact your system administrator</p>
        </div>
    </div>
</body>
</html>
