<?php

namespace Tests\Unit;

use App\Services\Push\WebPush;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    /** The complete example of RFC 8291, Appendix A. */
    public function test_it_matches_the_official_example(): void
    {
        $body = WebPush::encrypt(
            'When I grow up, I want to be a watermelon',
            'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4', 'BTBZMqHH6r4Tts7J_aSIgg',
            ['public' => WebPush::decode('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8'), 'private' => WebPush::decode('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw')],
            WebPush::decode('DGv6ra1nlYgDCS1FRnbzlw'),
        );
        $this->assertSame('DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN', WebPush::encode($body));
    }

    public function test_the_server_signature_can_be_checked_with_the_public_key(): void
    {
        $k = WebPush::newKeys();
        config(['astrea.push.public_key' => WebPush::encode($k['public']), 'astrea.push.private_key' => WebPush::encode($k['private'])]);
        for ($i = 0; $i < 20; $i++) { // r or s is sometimes shorter than 32 bytes
            $h = WebPush::headers('https://fcm.googleapis.com/fcm/send/'.$i)['Authorization'];
            $this->assertSame(1, preg_match('/^vapid t=(([\w-]+)\.([\w-]+))\.([\w-]+), k=([\w-]+)$/', $h, $m));
            $this->assertSame('https://fcm.googleapis.com', json_decode(WebPush::decode($m[3]))->aud);
            [$r, $s] = str_split(WebPush::decode($m[4]), 32);
            $int = function ($n) { $n = ltrim($n, "\0"); $n = ord($n[0]) > 127 ? "\0".$n : $n; return "\x02".chr(strlen($n)).$n; };
            $der = "\x30".chr(strlen($int($r).$int($s))).$int($r).$int($s);
            $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$k['public']), 64)."-----END PUBLIC KEY-----";
            $this->assertSame(1, openssl_verify($m[1], $der, $pem, OPENSSL_ALGO_SHA256));
        }
    }

    public function test_only_real_push_services_are_contacted(): void
    {
        foreach (['https://fcm.googleapis.com/fcm/send/x', 'https://updates.push.services.mozilla.com/wpush/v2/x', 'https://web.push.apple.com/x', 'https://wns2-am3p.notify.windows.com/w/?token=x'] as $ok) {
            $this->assertTrue(WebPush::allowed($ok), $ok);
        }
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com.evil.test/x', 'https://evil.test/fcm.googleapis.com', 'https://fcm.googleapis.com:8443/x', 'https://a@fcm.googleapis.com/x', 'file:///etc/passwd', ''] as $bad) {
            $this->assertFalse(WebPush::allowed($bad), $bad);
        }
    }
}
