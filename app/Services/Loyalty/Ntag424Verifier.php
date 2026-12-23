<?php

namespace App\Services\Loyalty;

use App\Models\Business;
use App\Models\Ntag424Chip;
use App\Models\Ntag424Link;
use App\Services\Tracking\CodeGenerator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * NTAG 424 DNA "Secure Unique NFC" (NXP AN12196). On every tap the chip writes into the address:
 *   d = its ID and tap counter, encrypted (AES-128, meta key)    m = a signature over them (CMAC, file key)
 * Only the server and the chip know the keys, so an address cannot be invented; the counter only goes up,
 * so an address that was used once (or is older than one that was used) never works again.
 */
class Ntag424Verifier
{
    public function __construct(private TenantContext $tenant, private CodeGenerator $codes) {}

    /** The business's link; made with fresh random keys the first time. */
    public function ensureLink(Business $business): Ntag424Link
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            if ($link = Ntag424Link::first()) {
                return $link;
            }
            $link = new Ntag424Link;
            $link->forceFill([
                'business_id' => $business->id,
                'code' => $this->codes->unique(),
                'keys' => array_map(fn () => strtoupper(bin2hex(random_bytes(16))), ['master' => 0, 'meta' => 1, 'file' => 2]),
            ]);
            try {
                $link->save();
            } catch (UniqueConstraintViolationException) {
                return Ntag424Link::firstOrFail(); // made by a parallel request
            }

            return $link;
        });
    }

    /** Checks the signature only. Returns [chip ID, tap counter], or null when the address was not made by a chip of this link. */
    public function read(Ntag424Link $link, string $data, string $mac): ?array
    {
        if (! preg_match('/^[0-9a-f]{32}$/i', $data) || ! preg_match('/^[0-9a-f]{16}$/i', $mac)) {
            return null;
        }
        $keys = $link->keys;
        $plain = openssl_decrypt(hex2bin($data), 'aes-128-cbc', hex2bin($keys['meta']), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
        if ($plain === false || $plain[0] !== "\xC7") { // chip ID (7 bytes) and counter both present
            return null;
        }
        $id = substr($plain, 1, 7);
        $counter = substr($plain, 8, 3); // least significant byte first

        $session = self::cmac(hex2bin($keys['file']), "\x3C\xC3\x00\x01\x00\x80".$id.$counter);
        $full = self::cmac($session, '');
        $short = '';
        for ($i = 1; $i < 16; $i += 2) {
            $short .= $full[$i];
        }

        return hash_equals($short, hex2bin($mac)) ? [strtoupper(bin2hex($id)), unpack('V', $counter."\0")[1]] : null;
    }

    /** Uses the tap up, atomically: true exactly once per counter, and only while it is newer than every earlier one. */
    public function consume(Business $business, string $uid, int $counter): bool
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $uid, $counter) {
            $newer = fn () => Ntag424Chip::where('uid', $uid)->where('last_counter', '<', $counter)->update(['last_counter' => $counter, 'last_tap_at' => now()]) === 1;
            if ($newer()) {
                return true;
            }
            if (Ntag424Chip::where('uid', $uid)->exists()) {
                return false;
            }
            try {
                (new Ntag424Chip)->forceFill(['business_id' => $business->id, 'uid' => $uid, 'last_counter' => $counter, 'first_tap_at' => now(), 'last_tap_at' => now()])->save();

                return true;
            } catch (UniqueConstraintViolationException) {
                return $newer(); // the first tap arrived twice at once: only a newer one still counts
            }
        });
    }

    /** AES-128 CMAC (RFC 4493). */
    public static function cmac(string $key, string $message): string
    {
        $aes = fn (string $block) => openssl_encrypt($block, 'aes-128-ecb', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        $double = function (string $b): string {
            $out = '';
            for ($i = 0; $i < 16; $i++) {
                $out .= chr(((ord($b[$i]) << 1) | ($i < 15 ? ord($b[$i + 1]) >> 7 : 0)) & 0xFF);
            }
            if (ord($b[0]) & 0x80) {
                $out[15] = chr(ord($out[15]) ^ 0x87);
            }

            return $out;
        };
        $k1 = $double($aes(str_repeat("\0", 16)));
        $blocks = $message === '' ? [''] : str_split($message, 16);
        $last = array_pop($blocks);
        $last = strlen($last) === 16 ? $last ^ $k1 : str_pad($last."\x80", 16, "\0") ^ $double($k1);
        $x = str_repeat("\0", 16);
        foreach ($blocks as $b) {
            $x = $aes($x ^ $b);
        }

        return $aes($x ^ $last);
    }

    /** Where the chip must write inside its file, counted from the first byte of the NDEF file. */
    public static function offsets(string $template): array
    {
        $text = preg_replace('#^https?://#', '', $template);

        return ['data' => 7 + strpos($text, '?d=') + 3, 'mac' => 7 + strpos($text, '&m=') + 3];
    }
}
