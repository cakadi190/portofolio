{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $title }}</title>
        <link>{{ route('blog.index') }}</link>
        <description>{{ $description }}</description>
        <language>{{ app()->getLocale() }}</language>
        <lastBuildDate>{{ $updated->toRssString() }}</lastBuildDate>
        <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
@foreach ($posts as $post)
        <item>
            <title>{{ $post['title'] }}</title>
            <link>{{ $post['link'] }}</link>
            <guid isPermaLink="true">{{ $post['link'] }}</guid>
            <pubDate>{{ $post['published']->toRssString() }}</pubDate>
@if ($post['author'])
            <dc:creator xmlns:dc="http://purl.org/dc/elements/1.1/">{{ $post['author'] }}</dc:creator>
@endif
            <description>{{ $post['description'] }}</description>
        </item>
@endforeach
    </channel>
</rss>
