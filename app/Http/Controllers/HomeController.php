<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Career;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\SpeakingEngagement;
use App\Services\ImageService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the public homepage.
     */
    public function index(): Response
    {
        return Inertia::render('app/index', [
            'stats' => $this->stats(),
            'portfolios' => Portfolio::query()
                ->with(['services:id,name,color', 'technologies:id,name,icon'])
                ->latest()
                ->take(3)
                ->get()
                ->map(fn (Portfolio $portfolio): array => [
                    'name' => $portfolio->name,
                    'slug' => $portfolio->slug,
                    'image' => ImageService::thumbnailUrl($portfolio->image),
                    'shortDesc' => $portfolio->short_desc,
                    'services' => $portfolio->services->map(fn ($service): array => [
                        'name' => $service->name,
                        'color' => $service->color,
                    ]),
                    'technologies' => $portfolio->technologies->map(fn ($technology): array => ['name' => $technology->name, 'icon' => $technology->icon]),
                ]),
            'speakings' => $this->speakings(),
            'posts' => Post::query()
                ->published()
                ->with(['categories:id,name,name_en,color', 'tags:id,name,name_en', 'author:id,name'])
                ->latest('published_at')
                ->take(3)
                ->get()
                ->map(fn (Post $post): array => [
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->excerpt,
                    'coverImage' => ImageService::thumbnailUrl($post->cover_image),
                    'author' => $post->author?->name,
                    'categories' => $post->categories->map(fn ($category): array => [
                        'name' => $category->name,
                        'color' => $category->color,
                    ]),
                    'tags' => $post->tags->pluck('name'),
                ]),
        ]);
    }

    /**
     * Headline numbers for the homepage count cards, derived from the CV data.
     *
     * @return list<array{value: int, suffix: string, label: string}>
     */
    private function stats(): array
    {
        $firstCareerStart = Career::query()->min('start_date');
        $years = $firstCareerStart ? (int) Carbon::parse($firstCareerStart)->diffInYears(now()) : 0;

        return [
            ['value' => $years, 'suffix' => '+', 'label' => __('home.stats.years')],
            ['value' => Portfolio::query()->where('is_private', false)->count(), 'suffix' => '+', 'label' => __('home.stats.projects')],
            ['value' => Award::query()->count(), 'suffix' => '', 'label' => __('home.stats.awards')],
            ['value' => SpeakingEngagement::query()->published()->count(), 'suffix' => '', 'label' => __('home.stats.speaking')],
        ];
    }

    /**
     * Up to three published engagements for the homepage: upcoming ones
     * (nearest first), topped up with the most recent past ones.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function speakings(): Collection
    {
        $upcoming = SpeakingEngagement::query()
            ->published()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->take(3)
            ->get();

        $past = SpeakingEngagement::query()
            ->published()
            ->where('starts_at', '<', now())
            ->orderByDesc('starts_at')
            ->take(3 - $upcoming->count())
            ->get();

        return $upcoming->concat($past)->map(fn (SpeakingEngagement $engagement): array => [
            'id' => $engagement->id,
            'title' => $engagement->title,
            'organizer' => $engagement->organizer,
            'roleLabel' => $engagement->role->label(),
            'formatLabel' => $engagement->format->label(),
            'location' => $engagement->location,
            'startsAt' => $engagement->starts_at->format('Y-m-d H:i'),
            'endsAt' => $engagement->ends_at?->format('Y-m-d H:i'),
            'registrationUrl' => $engagement->registration_url,
            'description' => $engagement->description,
            'poster' => ImageService::thumbnailUrl($engagement->poster, 320),
            'isUpcoming' => ! $engagement->hasEnded(),
        ]);
    }
}
