@props(['sections'])

{{-- Lists a long page's sections. $sections maps each heading's id to its label. --}}
<nav aria-labelledby="page-contents" class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
    <h2 id="page-contents" class="font-semibold text-zinc-950 dark:text-white">On this page</h2>
    <ol class="mt-3 grid gap-2 sm:grid-cols-2">
        @foreach ($sections as $id => $label)
            <li><a href="#{{ $id }}" class="text-blue-900 underline dark:text-blue-300">{{ $label }}</a></li>
        @endforeach
    </ol>
</nav>
