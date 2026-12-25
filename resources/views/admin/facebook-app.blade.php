<x-layouts.admin title="Facebook App">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Facebook App</h1><p class="mt-1 text-sm text-slate-500">Gyms log in with this app on Ads Connect to subscribe their pages and see ad insights.</p></div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
        <h2 class="mb-2 font-semibold text-slate-900">Set up</h2>
        <ol class="list-inside list-decimal space-y-1">
            <li>Create a Business app on developers.facebook.com and add the Facebook Login product.</li>
            <li>Add this Valid OAuth Redirect URI: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-800">{{ $redirectUri }}</code></li>
            <li>Request the permissions {{ implode(', ', \App\Support\FacebookGraph::SCOPES) }} through App Review.</li>
            <li>Copy the App ID and App Secret from App settings › Basic.</li>
        </ol>
    </section>
    <form method="POST" action="{{ route('admin.facebook-app.update') }}" class="flex flex-col gap-4">
        @csrf @method('PUT')
        <x-form.section title="App Credentials" description="The secret is stored encrypted and never shown again." icon="settings">
            <x-form.input name="app_id" label="App ID" :value="$app->setting('app_id')" maxlength="30" required />
            <x-form.input name="app_secret" label="App Secret" type="password" autocomplete="off" :value="null" :placeholder="$app->masked('app_secret') ?? 'Paste the App Secret'" :hint="$app->credential('app_secret') ? 'Saved. Leave empty to keep it.' : null" :required="! $app->credential('app_secret')" />
        </x-form.section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Facebook App</button></div>
    </form>
</x-layouts.admin>
