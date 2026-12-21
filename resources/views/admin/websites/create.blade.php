{{-- Super Admin · Add New Website (Step 1). Creating it continues in the editor at Step 2. --}}
<x-layouts.admin :title="__('website.create.title')" :purpose="__('website.create.purpose')">
    <nav class="editor-steps mb-6" aria-label="{{ __('website.steps_label') }}">
        @foreach ([1 => 'info', 2 => 'design', 3 => 'features'] as $n => $key)
            <span class="editor-step" @if ($n === 1) aria-current="step" @else aria-disabled="true" @endif>
                <span class="editor-step__n">{{ $n }}</span><span class="editor-step__label">{{ __('website.step.'.$key) }}</span>
            </span>
        @endforeach
    </nav>
    <div class="panel max-w-4xl">
        @include('website._info', ['creating' => true, 'admin' => true, 'business' => null])
    </div>
</x-layouts.admin>
