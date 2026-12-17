@php
    $rows = old('q', array_pad(array_map(fn ($q) => $q + ['options_en' => [], 'options_ar' => []], $survey->questions), \App\Models\Survey::MAX_QUESTIONS, ['type' => 'rating']));
@endphp
<x-layouts.owner :title="__('engagement.owner.edit_questions')" :purpose="__('engagement.owner.survey_form_purpose', ['max' => \App\Models\Survey::MAX_QUESTIONS])">
    @include('dashboard.engagement._nav')
    @error('q')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('dashboard.engagement.survey.update') }}" class="max-w-3xl" novalidate>
        @csrf @method('PUT')
        @foreach ($rows as $i => $q)
            @php $opt = fn ($k) => is_array($q[$k] ?? null) ? implode("\n", $q[$k]) : ($q[$k] ?? ''); @endphp
            <fieldset class="py-6 border-t border-rule">
                <legend class="section-label">{{ __('engagement.owner.question_n', ['n' => $i + 1]) }}</legend>
                <input type="hidden" name="q[{{ $i }}][id]" value="{{ $q['id'] ?? '' }}">
                <div class="grid sm:grid-cols-2 gap-x-6">
                    <x-admin.field :name="'q['.$i.'][text_en]'" :label="__('engagement.owner.q_text_en')" :value="$q['text_en'] ?? ''" maxlength="160" />
                    <x-admin.field :name="'q['.$i.'][text_ar]'" :label="__('engagement.owner.q_text_ar')" :value="$q['text_ar'] ?? ''" maxlength="160" dir="rtl" />
                    <x-admin.field :name="'q['.$i.'][type]'" :label="__('engagement.owner.q_type')" :value="$q['type'] ?? 'rating'" :options="collect(\App\Models\Survey::TYPES)->mapWithKeys(fn ($t) => [$t => __('engagement.owner.type.'.$t)])->all()" />
                    <label class="flex gap-2 items-center mt-7 text-[14px]"><input type="hidden" name="q[{{ $i }}][required]" value="0"><input type="checkbox" name="q[{{ $i }}][required]" value="1" @checked($q['required'] ?? false)> {{ __('engagement.owner.q_required') }}</label>
                    <x-admin.field :name="'q['.$i.'][options_en]'" type="textarea" :label="__('engagement.owner.q_options_en')" :value="$opt('options_en')" :hint="__('engagement.owner.q_options_hint')" />
                    <x-admin.field :name="'q['.$i.'][options_ar]'" type="textarea" :label="__('engagement.owner.q_options_ar')" :value="$opt('options_ar')" dir="rtl" />
                </div>
            </fieldset>
        @endforeach
        <p class="hint">{{ __('engagement.owner.questions_hint') }}</p>
        <div class="mt-6 grid gap-2 text-[14px]">
            <label class="flex gap-2 items-center"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $survey->is_active))> {{ __('engagement.owner.survey_active') }}</label>
            <label class="flex gap-2 items-center"><input type="hidden" name="show_survey_card" value="0"><input type="checkbox" name="show_survey_card" value="1" @checked(old('show_survey_card', $showCard))> {{ __('engagement.owner.show_survey_card') }}</label>
        </div>
        <div class="flex flex-wrap gap-3 mt-8"><button type="submit" class="btn">{{ __('engagement.owner.save') }}</button><a href="{{ route('dashboard.engagement.survey') }}" class="btn btn-quiet">{{ __('engagement.owner.back') }}</a></div>
    </form>
</x-layouts.owner>
