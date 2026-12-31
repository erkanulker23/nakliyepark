@php $level = $level ?? 2; @endphp
<article class="group relative flex flex-col">
    <div class="overflow-hidden rounded-3xl aspect-[16/10]">@include('blog.partials.cover', ['post' => $post])</div>
    <p class="mt-5 text-sm text-zinc-500 dark:text-zinc-400">{{ implode(', ', array_filter([$post->category?->name, $post->published_at?->locale('tr')->translatedFormat('j F Y')])) }}</p>
    <h{{ $level }} class="mt-2 text-[1.375rem] leading-snug font-semibold tracking-[-0.015em]"><a href="{{ route('blog.show', $post->slug) }}" class="np-underline after:absolute after:inset-0">{{ $post->title }}</a></h{{ $level }}>
    @if($post->teaser)<p class="mt-2 leading-relaxed text-zinc-600 dark:text-zinc-400 line-clamp-3">{{ $post->teaser }}</p>@endif
</article>
