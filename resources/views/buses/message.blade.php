@php($colour = \App\Relay\WriterColour::of($message->writer))
<p class="mb-1 text-xs">
    <span class="font-semibold {{ $colour['name'] }}">{{ $message->writer }}</span>
    <span class="text-zinc-400">{{ $message->created_at->format('Y-m-d H:i') }} · #{{ $message->seq }}</span>
</p>
<pre class="whitespace-pre-wrap border-l-4 pl-3 font-mono text-sm text-zinc-800 {{ $colour['bar'] }}">{{ $message->text }}</pre>
