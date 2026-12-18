<meta name="theme-color" content="#0a3268" />
<meta name="application-name" content="{{ config('app.name') }}" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="default" />
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}" />
<meta name="mobile-web-app-capable" content="yes" />
@if (config('mobile-spa.enabled') && config('mobile-spa.auto_redirect'))
<meta name="mobile-spa" content="enabled" />
@endif
<link rel="manifest" href="{{ route('pwa.manifest') }}?v=5" />
@php($customFavicon = \App\Models\StoreSetting::favicon())
@if ($customFavicon)
<link rel="icon" type="{{ $customFavicon['type'] }}" href="{{ $customFavicon['url'] }}" />
@else
<link rel="icon" href="{{ asset('favicon.ico') }}?v=4" sizes="any" />
<link rel="icon" type="image/png" sizes="48x48" href="{{ asset('pwa/favicon-48x48.png') }}?v=4" />
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('pwa/favicon-32x32.png') }}?v=4" />
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('pwa/favicon-16x16.png') }}?v=4" />
@endif
<link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Models\StoreSetting::appIcons()['apple'] }}" />
