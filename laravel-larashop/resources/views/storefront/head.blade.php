<title>{{ $title }} - {{ config('app.name') }}</title>
    <meta name="description" content="{{ $description }}" />
@if ($url)
    <link rel="canonical" href="{{ $url }}" />
    <meta property="og:url" content="{{ $url }}" />
@else
    <meta name="robots" content="noindex" />
@endif
    <meta property="og:type" content="{{ $type }}" />
    <meta property="og:site_name" content="{{ config('app.name') }}" />
    <meta property="og:locale" content="id_ID" />
    <meta property="og:title" content="{{ $title }}" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:image" content="{{ $image }}" />
    <meta name="twitter:card" content="summary_large_image" />
@if ($structuredData)
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
@endif
