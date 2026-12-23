<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $business->label }}</title>
<style>
body { margin: 0; font-family: system-ui, sans-serif; background: transparent; }
{!! $css !!}
</style>
</head>
<body>
<!--
{!! __('card.file_help') !!}
-->
<x-loyalty-card :design="$design" :business="$business" :n="0" :logo-src="$src" />
</body>
</html>
