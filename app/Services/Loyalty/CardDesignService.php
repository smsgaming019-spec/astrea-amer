<?php

namespace App\Services\Loyalty;

use App\Models\Business;
use App\Models\LoyaltyCustomer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\Website\SiteImporter;
use App\Support\CardDesign;
use App\Support\Contrast;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The loyalty card design of one business: save the standard card's look, upload a card in HTML or ZIP, and hand the
 * uploaded card to the browser. An uploaded card uses the same importer and sandbox as an uploaded website.
 */
class CardDesignService
{
    /** The script that fills an uploaded card. One copy, used on the customer's phone and in the preview. */
    private const READER = 'js/card-reader.js';

    public function __construct(
        private LoyaltyService $loyalty,
        private SiteImporter $importer,
        private MediaService $media,
        private AuditLogger $audit,
        private TenantContext $tenant,
    ) {
    }

    /** @return array<string, mixed> */
    public function of(Business $business): array
    {
        return CardDesign::of($this->loyalty->settings($business)->card_design);
    }

    /** @param array<string, mixed> $data validated: mode, icon, shape, frame, logo_mode, title, subtitle, colors */
    public function save(Business $business, array $data, ?UploadedFile $logo, User $actor): void
    {
        $colors = array_map('strtolower', $data['colors']);
        foreach ([['text', 'background', 4.5], ['accent', 'background', 3], ['mark', 'stamp', 3]] as [$front, $back, $min]) {
            if (Contrast::ratio($colors[$front], $colors[$back]) < $min) {
                throw ValidationException::withMessages(['colors.'.$front => __('card.contrast_'.$front)]);
            }
        }
        $now = $this->of($business);
        if ($data['mode'] === 'custom' && ! $now['custom']) {
            throw ValidationException::withMessages(['mode' => __('card.no_file')]);
        }
        $uuid = $logo ? $this->media->store($business, $logo, 'logo', $actor)->uuid : $now['logo'];
        if ($data['logo_mode'] === 'own' && ! $uuid) {
            throw ValidationException::withMessages(['logo' => __('card.logo_missing')]);
        }
        $this->write($business, ['colors' => $colors, 'logo' => $uuid] + $data + $now, $actor, 'loyalty.card_design_saved');
    }

    /** Stores the file. Customers see it only when "My design" is chosen and saved. */
    public function upload(Business $business, UploadedFile $file, User $actor): void
    {
        [$path, $root, $report] = strtolower($file->getClientOriginalExtension()) === 'zip'
            ? $this->importer->importZip($business->id, $file) : $this->importer->importHtml($business->id, $file);
        $now = $this->of($business);
        // A new file never replaces the card customers are using before it was looked at: they go back to the ready card.
        $custom = ['key' => pathinfo($root ?? $path, PATHINFO_FILENAME), 'path' => $path, 'root' => $root, 'uploaded_at' => now()->toIso8601String(), 'own_look' => $this->hasOwnLook($path, $root),
            'report' => array_intersect_key($report, array_flip(['kind', 'file', 'files', 'missing', 'root_relative', 'skipped']))];
        $this->write($business, ['custom' => $custom, 'mode' => 'ready'] + $now, $actor, 'loyalty.card_design_uploaded');
        if ($old = $now['custom']) {
            $old['root'] ? Storage::disk('local')->deleteDirectory($old['root']) : Storage::disk('local')->delete($old['path']);
        }
    }

    /** Address of the uploaded card (sandbox host in production). Holds no customer data. */
    public static function url(Business $business, array $custom): string
    {
        $entry = $custom['root'] ? substr($custom['path'], strlen($custom['root']) + 1) : 'index.html';

        return rtrim((string) (config('astrea.sandbox_url') ?: config('app.url')), '/')."/_card/{$business->id}/{$custom['key']}/".$entry;
    }

    /** What the page tells an uploaded card. The phone number is never sent. */
    public function payload(Business $business, array $design, int $n, ?string $name, ?string $siteLogo): array
    {
        $logo = CardDesign::logo($design, $siteLogo);

        return [
            'type' => 'astrea-card', 'count' => $n, 'max' => LoyaltyCustomer::VISITS_PER_REWARD, 'left' => LoyaltyCustomer::VISITS_PER_REWARD - $n,
            'name' => $name, 'business' => CardDesign::title($design, $business), 'message' => self::message($n),
            'logo' => $logo ? route('media.show', $logo) : null, 'locale' => app()->getLocale(),
        ];
    }

    public static function message(int $n): string
    {
        return __($n >= LoyaltyCustomer::VISITS_PER_REWARD ? 'loyalty.card.ready' : 'loyalty.card.gift');
    }

    public function withReader(string $html, bool $ownLook): string
    {
        $script = '<script>window.ASTREA_OWN_LOOK='.($ownLook ? 'true' : 'false').';</script><script>'.file_get_contents(resource_path(self::READER)).'</script>';
        $at = strripos($html, '</body>');

        return $at === false ? $html.$script : substr($html, 0, $at).$script.substr($html, $at);
    }

    /** The current ready card as one HTML file, to edit and upload again. */
    public function download(Business $business, ?string $siteLogo): string
    {
        $design = $this->of($business);
        $src = null;
        if ($uuid = CardDesign::logo($design, $siteLogo)) {
            $media = $this->tenant->forBusiness($business->id, fn () => \App\Models\Media::where('uuid', $uuid)->first());
            $src = $media ? 'data:'.$media->mime.';base64,'.base64_encode((string) Storage::disk($media->disk)->get($media->path)) : null;
        }

        return view('website.card-file', ['business' => $business, 'design' => $design, 'src' => $src, 'css' => file_get_contents(resource_path('css/loyalty-card.css'))])->render();
    }

    /** Does the design itself say how a collected day looks (.is-on, or the astrea:card event)? If not, waiting days are faded. */
    private function hasOwnLook(string $path, ?string $root): bool
    {
        $disk = Storage::disk('local');
        foreach ($root ? $disk->allFiles($root) : [$path] as $file) {
            if (preg_match('/\.(html?|css|m?js)$/i', $file) && preg_match('/\.is-on\b|astrea:card/', (string) $disk->get($file))) {
                return true;
            }
        }

        return false;
    }

    private function write(Business $business, array $design, User $actor, string $action): void
    {
        $settings = $this->loyalty->settings($business);
        $before = $settings->card_design;
        $design = array_intersect_key($design, CardDesign::DEFAULTS + ['colors' => 1]);
        $this->tenant->forBusiness($business->id, fn () => $settings->forceFill(['card_design' => $design])->save());
        $this->audit->log($action, $settings, ['card_design' => $before], ['card_design' => $design], $actor, $business->id);
    }
}
