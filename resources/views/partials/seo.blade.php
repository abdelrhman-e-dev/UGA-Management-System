@php
    $seoTitle = trim($__env->yieldContent('title')) ?: config('seo.title');
    $seoDescription = trim($__env->yieldContent('description')) ?: config('seo.description');
    $seoUrl = url()->current();
    $seoImage = asset(config('seo.image'));
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="keywords" content="{{ config('seo.keywords') }}">
<meta name="author" content="{{ config('seo.author') }}">
<meta name="robots" content="{{ config('seo.robots') }}">
<meta name="theme-color" content="{{ config('seo.theme_color') }}">
<meta name="application-name" content="{{ config('seo.site_name') }}">
<link rel="canonical" href="{{ $seoUrl }}">
<link rel="icon" type="image/svg+xml" href="{{ asset(config('seo.icon')) }}">
<link rel="apple-touch-icon" href="{{ asset(config('seo.apple_touch_icon')) }}">

<meta property="og:locale" content="{{ config('seo.locale') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('seo.site_name') }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:alt" content="{{ config('seo.site_name') }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
