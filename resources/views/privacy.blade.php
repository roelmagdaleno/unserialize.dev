<x-layouts.app>
    <article class="mt-10 max-w-4xl space-y-6 leading-7 text-zinc-700 dark:text-zinc-300">
        <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">Privacy and retention</h1>
        <p class="text-zinc-500 dark:text-zinc-400">Last reviewed December 12, 2026.</p>

        <section aria-labelledby="summary" class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <h2 id="summary" class="font-semibold text-zinc-950 dark:text-white">In short</h2>
            <ul class="mt-3 list-disc space-y-2 pl-6">
                <li>What you paste is converted in memory. It is never stored or logged.</li>
                <li>Technical metadata about each visit, such as the User-Agent and the referring URL, stays in Unserialize's own database. It is never shared with an analytics provider.</li>
                <li>That metadata is deleted after {{ config('telemetry.retention_days') }} days, and no backup keeps a copy.</li>
            </ul>
        </section>

        <x-page-contents :sections="[
            'conversions' => 'What happens to what you paste',
            'usage-metadata' => 'Technical usage metadata',
            'author-photo' => 'Author photo',
            'limits' => 'Limits and unsupported data',
            'legacy-links' => 'Legacy output links',
            'contact' => 'Contact',
        ]" />

        <section class="scroll-mt-6 space-y-3" id="conversions" aria-labelledby="conversions-heading">
            <h2 id="conversions-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">What happens to what you paste</h2>
            <p>New conversions are processed in memory. Your serialized input is transmitted to the Unserialize server, converted, returned to your browser, and not stored in the outputs database.</p>
            <p>Request bodies are not recorded in application logs or Nightwatch. Operational telemetry uses only the interface, outcome category, a diagnostic category, formatting traits such as whether a browser value was wrapped in quotes, latency, and an input-size bucket—not submitted serialized values, byte offsets, or converted content.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="usage-metadata" aria-labelledby="usage-metadata-heading">
            <h2 id="usage-metadata-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Technical usage metadata</h2>
            <p>Separately from conversion content, Unserialize records technical metadata about how it is used: the browser or client User-Agent string, the request URL, and the referring URL, along with the interface, outcome, and timing described above. This is not anonymous data. A User-Agent, a URL, and a timestamp can describe a particular visit, and a URL you arrive from may itself carry information about you.</p>
            <p>This metadata is stored only in Unserialize's own database. It is never sent to Google Analytics or any other third-party analytics provider, it is never exposed through a public endpoint, and it is not used to build a profile, a fingerprint, or a unique-visitor count. Credentials embedded in a URL are removed and the values of sensitive query keys such as <code>token</code>, <code>api_key</code>, and <code>password</code> are replaced before anything is written.</p>
            <p>Usage metadata is deleted automatically after {{ config('telemetry.retention_days') }} days by a scheduled daily purge. The database is not backed up, so {{ config('telemetry.retention_days') }} days is the complete retention period and there is no copy that outlives it. Long-lived conversion counts are kept, but they hold only a date, an interface, an outcome, and a total.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="author-photo" aria-labelledby="author-photo-heading">
            <h2 id="author-photo-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Author photo</h2>
            <p>The footer of every page shows the author's photo from Gravatar, a service run by Automattic. Your browser requests it only when the footer comes close to the screen. Like any image request, it tells Gravatar your IP address and browser. It never includes what you paste.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="limits" aria-labelledby="limits-heading">
            <h2 id="limits-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Limits and unsupported data</h2>
            <p>Inputs are limited to 262,144 bytes. PHP objects are read as plain data: their classes are never loaded and none of their code runs. Invalid data and values that cannot be represented as JSON return an error.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="legacy-links" aria-labelledby="legacy-links-heading">
            <h2 id="legacy-links-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Legacy output links</h2>
            <p>Legacy output links created by an earlier version may remain available so existing links continue to work. They are excluded from search indexing and are not linked from public navigation or discovery files.</p>
        </section>

        <section class="scroll-mt-6 space-y-3" id="contact" aria-labelledby="contact-heading">
            <h2 id="contact-heading" class="text-xl font-semibold text-zinc-950 dark:text-white">Contact</h2>
            <p>Write to <a class="text-blue-900 underline dark:text-blue-300" href="mailto:roelmagdaleno@gmail.com">roelmagdaleno@gmail.com</a> about a legacy value or a privacy concern.</p>
        </section>
    </article>
</x-layouts.app>
