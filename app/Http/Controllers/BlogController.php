<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Setting;

class BlogController extends Controller
{
    public function index()
    {
        if (Setting::get('show_blog_page', '1') !== '1') {
            abort(404);
        }
        $categories = BlogCategory::orderBy('sort_order')->orderBy('name')->get();
        $selectedCategory = request('category');
        $searchQuery = request('q', '');

        $posts = BlogPost::published()
            ->with('category')
            ->when($selectedCategory, fn ($q) => $q->whereHas('category', fn ($cq) => $cq->where('slug', $selectedCategory)))
            ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                $q->where(function ($qry) use ($searchQuery) {
                    $qry->where('title', 'like', '%' . $searchQuery . '%')
                        ->orWhere('excerpt', 'like', '%' . $searchQuery . '%')
                        ->orWhere('content', 'like', '%' . $searchQuery . '%');
                });
            })
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('blog.index', compact('posts', 'categories', 'selectedCategory', 'searchQuery'));
    }

    public function show(string $slug)
    {
        if (Setting::get('show_blog_page', '1') !== '1') {
            abort(404);
        }
        $post = BlogPost::where('slug', $slug)->published()->with('category')->firstOrFail();
        $post::withoutTimestamps(fn () => $post->increment('view_count'));
        $otherPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->orderByRaw('category_id = ? DESC', [$post->category_id]))
            ->orderByDesc('published_at')
            ->limit(3)
            ->with('category')
            ->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'content', 'image', 'published_at']);
        return view('blog.show', compact('post', 'otherPosts'));
    }
}
