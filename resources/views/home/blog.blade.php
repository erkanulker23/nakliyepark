@if(($show_blog_page ?? true) && $sonBlog->count() > 0)
<section class="np-wide np-section">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="np-h1">Taşınma rehberi</h2>
        <a href="{{ route('blog.index') }}" class="btn-secondary min-h-[48px]">Tüm yazılar</a>
    </div>
    <div class="mt-10 grid md:grid-cols-3 gap-x-6 gap-y-12" data-stagger>
        @foreach($sonBlog as $post)@include('blog.partials.card', ['post' => $post, 'level' => 3])@endforeach
    </div>
</section>
@endif
