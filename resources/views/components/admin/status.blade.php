@props(['value'])
<span class="status {{ status_class($value) }}">{{ __('admin.status.'.$value) }}</span>
