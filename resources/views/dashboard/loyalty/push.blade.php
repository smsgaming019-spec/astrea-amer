@php
    $tz = $business->timezone;
    $colors = collect(\App\Support\CardDesign::PRESETS)->map(fn ($c) => [$c['background'], $c['accent']]);
    $later = old('when') !== 'now';
@endphp
<x-layouts.owner :title="__('push.owner.title')" :purpose="__('push.owner.purpose')">
    @include('dashboard.loyalty._nav')
    @if (! $available)
        <p class="flash mb-6" role="note">{{ __('push.owner.not_ready') }}</p>
    @else
    <div class="push" data-push-form data-fonts="{{ json_encode(\App\Models\PushMessage::FONTS) }}" data-sample-title="{{ __('push.owner.sample_title') }}" data-sample-body="{{ __('push.owner.sample_body') }}"
         data-reach="{{ __('push.owner.reach') }}" data-label-now="{{ __('push.owner.send_now') }}" data-label-later="{{ __('push.owner.schedule') }}">
        <form method="POST" action="{{ route('dashboard.loyalty.push.store') }}" enctype="multipart/form-data">
            @csrf
            <fieldset class="card-set">
                <legend>{{ __('push.owner.words') }}</legend>
                <x-admin.field name="title" :label="__('push.owner.headline')" maxlength="60" required :placeholder="__('push.owner.sample_title')" />
                <p class="hint num push-count" data-count-for="title"></p>
                <x-admin.field name="body" type="textarea" :label="__('push.owner.text')" maxlength="200" required :placeholder="__('push.owner.sample_body')" />
                <p class="hint num push-count" data-count-for="body"></p>
            </fieldset>

            <fieldset class="card-set">
                <legend>{{ __('push.owner.look') }}</legend>
                <p class="text-[13px] mb-2">{{ __('push.owner.font') }}</p>
                <div class="card-pick">
                    @foreach (\App\Models\PushMessage::FONTS as $key => $family)<label><input type="radio" name="font" value="{{ $key }}" @checked(old('font', 'clean') === $key)><span style="font-family: {{ $family }}; font-size: 17px">{{ __('push.owner.fonts.'.$key) }}</span></label>@endforeach
                </div>
                <p class="text-[13px] mt-4 mb-2">{{ __('push.owner.colors') }}</p>
                <div class="push-colors">
                    @foreach ($colors as $key => $pair)<button type="button" data-colors="{{ json_encode($pair) }}" style="background: {{ $pair[0] }}; color: {{ $pair[1] }}" aria-label="{{ __('card.preset.'.$key) }}" title="{{ __('card.preset.'.$key) }}">Aa</button>@endforeach
                </div>
                <div class="card-colors max-w-sm">
                    <label>{{ __('push.owner.background') }}<input type="color" name="background" value="{{ old('background', '#141213') }}"></label>
                    <label>{{ __('push.owner.text_color') }}<input type="color" name="text" value="{{ old('text', '#dcb676') }}"></label>
                </div>
                @error('text')<p class="error">{{ $message }}</p>@enderror
                <p class="text-[13px] mt-4 mb-2">{{ __('push.owner.picture') }}</p>
                <div class="card-pick">
                    @foreach (\App\Models\PushMessage::PICTURES as $p)<label><input type="radio" name="picture" value="{{ $p }}" @checked(old('picture', 'design') === $p)><span>{{ __('push.owner.pictures.'.$p) }}</span></label>@endforeach
                </div>
                <div class="mt-3" data-photo hidden><label class="card-file" for="push-image">{{ __('push.owner.photo_file') }}</label><input id="push-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="text-[13px] max-w-full"></div>
                @error('image')<p class="error">{{ $message }}</p>@enderror
                <p class="hint mt-3">{{ __('push.owner.font_note') }}</p>
            </fieldset>

            <fieldset class="card-set">
                <legend>{{ __('push.owner.who') }}</legend>
                <div class="card-pick">
                    @foreach ($counts as $a => $n)<label><input type="radio" name="audience" value="{{ $a }}" data-count="{{ $n }}" @checked(old('audience', 'all') === $a)><span>{{ __('push.owner.audience.'.$a) }}</span></label>@endforeach
                </div>
                <p class="mt-3 text-[14px]" data-reach aria-live="polite"></p>
                @if ($counts['all'] === 0)<p class="hint">{{ __('push.owner.nobody') }}</p>@endif
            </fieldset>

            <fieldset class="card-set">
                <legend>{{ __('push.owner.when') }}</legend>
                <div class="card-pick">
                    <label><input type="radio" name="when" value="later" @checked($later)><span>{{ __('push.owner.at_time') }}</span></label>
                    <label><input type="radio" name="when" value="now" @checked(! $later)><span>{{ __('push.owner.now') }}</span></label>
                </div>
                <div class="grid grid-cols-2 gap-4 mt-4 max-w-sm" data-later>
                    <x-admin.field name="date" type="date" :label="__('push.owner.date')" :value="now($tz)->format('Y-m-d')" :min="now($tz)->format('Y-m-d')" :max="now($tz)->addDays(60)->format('Y-m-d')" />
                    <x-admin.field name="time" type="time" :label="__('push.owner.time')" :value="now($tz)->addHour()->startOfHour()->format('H:i')" />
                </div>
                <p class="hint">{{ __('push.owner.limit', ['n' => \App\Services\Push\PushService::PER_DAY]) }}</p>
            </fieldset>
            <button type="submit" class="btn" data-send>{{ __('push.owner.schedule') }}</button>
        </form>

        <aside class="push-view" aria-label="{{ __('push.owner.preview') }}">
            <p class="push-view__h">{{ __('push.owner.on_phone') }}</p>
            <div class="push-note" data-note hidden>
                <div class="push-note__top">
                    <img src="{{ $logo ? route('media.show', $logo) : asset('brand/app-192.png') }}" alt="">
                    <div><b data-t="title" dir="auto"></b><p data-t="body" dir="auto"></p></div>
                </div>
                <canvas width="1024" height="512" aria-hidden="true"></canvas>
                <img data-photo-view alt="" hidden>
            </div>
            <p class="push-view__h push-view__h--2">{{ __('push.owner.opened') }}</p>
            <div class="offer"><img data-photo-view alt="" hidden><p class="offer-title" data-t="title" dir="auto"></p><p data-t="body" dir="auto"></p></div>
        </aside>
    </div>
    @endif

    <section class="mt-12" aria-labelledby="push-list">
        <h2 id="push-list" class="card-h">{{ __('push.owner.list') }}</h2>
        @if ($messages->isEmpty())
            <x-admin.empty :title="__('push.owner.empty')" :text="__('push.owner.empty_text')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('push.owner.headline') }}</th><th>{{ __('push.owner.when') }}</th><th>{{ __('push.owner.status') }}</th><th>{{ __('push.owner.sent_to') }}</th><th>{{ __('push.owner.opened_by') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($messages as $m)
                    <tr>
                        <td class="font-medium">{{ $m->title }}</td>
                        <td>{{ fmt_date($m->send_at, true, $tz) }}</td>
                        <td>{{ __('push.owner.state.'.$m->status) }}</td>
                        <td class="num">{{ $m->status === 'sent' ? $m->sent_count : '—' }}</td>
                        <td class="num">{{ $m->status === 'sent' ? $m->opened_count : '—' }}</td>
                        <td>@if ($m->status === 'scheduled')<x-admin.action :action="route('dashboard.loyalty.push.cancel', $m)" :label="__('push.owner.cancel')" :confirm="__('push.owner.cancel_confirm')" danger />@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <p class="hint mt-3">{{ __('push.owner.sent_note') }}</p>
            <div class="mt-6">{{ $messages->links() }}</div>
        @endif
    </section>
    @vite(['resources/css/push.css', 'resources/js/push-form.js'])
</x-layouts.owner>
