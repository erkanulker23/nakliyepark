<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\BlogAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class BlogPostController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::with('category');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($qry) use ($q) {
                $qry->where('title', 'like', '%' . $q . '%')
                    ->orWhere('slug', 'like', '%' . $q . '%')
                    ->orWhere('excerpt', 'like', '%' . $q . '%')
                    ->orWhere('content', 'like', '%' . $q . '%');
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            if ($request->status === 'published') {
                $query->published();
            } elseif ($request->status === 'scheduled') {
                $query->where('published_at', '>', now());
            } elseif ($request->status === 'draft') {
                $query->whereNull('published_at');
            }
        }
        if ($request->filled('featured')) {
            $query->where('featured', $request->boolean('featured'));
        }

        $posts = $query->latest()->paginate(15)->withQueryString();
        $filters = $request->only(['q', 'category_id', 'status', 'featured']);
        $categories = \App\Models\BlogCategory::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.blog.index', compact('posts', 'filters', 'categories'));
    }

    public function create()
    {
        $categories = BlogCategory::orderBy('sort_order')->orderBy('name')->get();
        return view('admin.blog.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:blog_categories,id',
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug',
            'meta_title' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string',
            'meta_description' => 'nullable|string|max:500',
            'content' => 'required|string',
            'ai_prompt' => 'nullable|string|max:5000',
            'image_file' => 'nullable|image|max:2048',
            'published_at' => 'nullable|date',
            'featured' => 'nullable|boolean',
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = $this->bosAdres($data['title']);
        }
        $data['featured'] = $request->boolean('featured');
        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('blog', 'public');
        }
        unset($data['image_file']);
        BlogPost::create($data);
        return redirect()->route('admin.blog.index')->with('success', 'Blog yazısı eklendi.');
    }

    public function edit(BlogPost $blog)
    {
        $blog->load('category');
        $categories = BlogCategory::orderBy('sort_order')->orderBy('name')->get();
        return view('admin.blog.edit', compact('blog', 'categories'));
    }

    public function update(Request $request, BlogPost $blog)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:blog_categories,id',
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug,' . $blog->id,
            'meta_title' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string',
            'meta_description' => 'nullable|string|max:500',
            'content' => 'required|string',
            'ai_prompt' => 'nullable|string|max:5000',
            'image_file' => 'nullable|image|max:2048',
            'published_at' => 'nullable|date',
            'featured' => 'nullable|boolean',
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = $this->bosAdres($data['title'], $blog->id);
        }
        $data['featured'] = $request->boolean('featured');
        if ($request->hasFile('image_file')) {
            if ($blog->image && ! Str::startsWith($blog->image, 'http') && Storage::disk('public')->exists($blog->image)) {
                Storage::disk('public')->delete($blog->image);
            }
            $data['image'] = $request->file('image_file')->store('blog', 'public');
        }
        unset($data['image_file']);
        // Formda saniye yok: dakika aynıysa yayın zamanına dokunulmaz
        if (! empty($data['published_at']) && $blog->published_at?->format('Y-m-d H:i') === \Illuminate\Support\Carbon::parse($data['published_at'])->format('Y-m-d H:i')) {
            unset($data['published_at']);
        }
        $blog->update($data);
        return redirect()->route('admin.blog.index')->with('success', 'Blog yazısı güncellendi.');
    }

    public function destroy(BlogPost $blog)
    {
        $blog->delete();
        return redirect()->route('admin.blog.index')->with('success', 'Blog yazısı silindi.');
    }

    /**
     * Yapay zeka ile blog içeriği oluşturur.
     */
    public function generateAi(Request $request, BlogAiService $aiService)
    {
        $validated = $request->validate([
            'topic' => 'required|string|max:500',
            'additional_instructions' => 'nullable|string|max:1000',
        ]);

        try {
            $result = $aiService->generate(
                $validated['topic'],
                $validated['additional_instructions'] ?? null
            );

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Yapay zeka içerik oluşturamadı. Lütfen tekrar deneyin.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bir hata oluştu: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Aynı başlık ikinci kez kullanılırsa adresin sonuna sayı ekler. */
    private function bosAdres(string $baslik, ?int $haric = null): string
    {
        $kok = Str::slug($baslik) ?: 'yazi';
        for ($i = 1, $adres = $kok; BlogPost::where('slug', $adres)->when($haric, fn ($q) => $q->where('id', '!=', $haric))->exists(); $adres = $kok.'-'.++$i);

        return $adres;
    }
}
