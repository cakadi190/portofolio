<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\SystemSettingService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class BlogFeedController extends Controller
{
    private const int LIMIT = 30;

    /**
     * RSS 2.0 feed of the newest published articles, in Indonesian (shared slugs, canonical `/id` URLs).
     */
    public function __invoke(SystemSettingService $settings): Response
    {
        $posts = Post::query()
            ->published()
            ->with('author:id,name')
            ->latest('published_at')
            ->limit(self::LIMIT)
            ->get(['id', 'user_id', 'title', 'title_en', 'slug', 'excerpt', 'excerpt_en', 'content', 'content_en', 'published_at', 'updated_at'])
            ->map(fn (Post $post): array => [
                'title' => $post->title,
                'link' => route('blog.show', $post),
                'description' => $post->excerpt ?: Str::limit(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($post->content)))), 300),
                'author' => $post->author?->name,
                'published' => $post->published_at,
            ]);

        $xml = view('misc.feed', [
            'title' => config('app.name'),
            'description' => (string) $settings->get('seo_description', __('seo.description')),
            'posts' => $posts,
            'updated' => $posts->first()['published'] ?? now(),
        ])->render();

        // The declaration is split so no literal open tag exists in source (breaks under short_open_tag).
        return response('<'.'?xml version="1.0" encoding="UTF-8"?'.">\n".$xml)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
