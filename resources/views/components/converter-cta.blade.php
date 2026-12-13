{{-- Closes a content page by sending the reader to the converter. --}}
<aside aria-labelledby="converter-cta" class="flex flex-col gap-4 rounded-xl bg-zinc-900 p-6 text-white sm:flex-row sm:items-center sm:justify-between dark:bg-zinc-800">
    <div>
        <h2 id="converter-cta" class="text-lg font-semibold">Try it in the converter</h2>
        <p class="mt-1 text-zinc-300">Paste a serialized value and read it as clean JSON. Nothing you paste is stored.</p>
    </div>
    <a href="{{ route('home') }}" class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-white px-5 font-medium text-zinc-900 hover:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Open the converter</a>
</aside>
