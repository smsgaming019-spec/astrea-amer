{{-- "Watch how it works" (self-playing tour) and "Try demo" for one bundle. Needs <x-demo.dialog /> on the page. --}}
@props(['bundle', 'demo' => null])
@php $demoKey = $demo ?? $bundle->key; @endphp
<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
    <button type="button" class="btn" data-demo-open="{{ $demoKey }}" data-demo-name="{{ $bundle->label }}" data-demo-tour="1" aria-haspopup="dialog">▶ {{ __('owner.watch_demo') }}</button>
    <button type="button" class="btn btn-quiet" data-demo-open="{{ $demoKey }}" data-demo-name="{{ $bundle->label }}" aria-haspopup="dialog">{{ __('owner.try_demo') }}</button>
</div>
