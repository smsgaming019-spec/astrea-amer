<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <!-- Official ASTREA mark (unaltered paths, colour from currentColor) -->
    <symbol id="mark" viewBox="29 87 535 535">
      <path transform="matrix(1,0,0,-1,555.5922,556.0908)" d="M0 0-57.021 38.023-181.186 209.824C-166.509 215.801-160.818 217.215-142.483 219.196Z" fill="currentColor"/>
      <path transform="matrix(1,0,0,-1,395.7737,309.83705)" d="M0 0C-17.301-.494-25.588-3.042-41.774-8.278L-101.301 73.056V156.946Z" fill="currentColor"/>
      <path transform="matrix(1,0,0,-1,37.0723,556.0908)" d="M0 0 257.798 403.2V319.348L38.18 27.53Z" fill="currentColor"/>
      <path transform="matrix(1,0,0,-1,292.1707,352.71754)" d="M0 0C-35.474-24.951-43.405-31.133-60.218-70.627-49.799-35.63-50.94-33.407-87.637-47.919-52.16-25.494-44.075-17.629-25.051 23.147-36.935-16.19-36.695-17.037 0 0" fill="currentColor"/>
      <path transform="matrix(1,0,0,-1,110.0584,494.7373)" d="M0 0C68.337 97.074 189.261 168.368 307.885 178.322 322.367 179.568 337.346 179.721 351.855 178.899 371.348 177.737 390.727 174.883 409.483 169.835 371.095 175.734 332.237 175.249 294.373 169.107 181.467 149.937 75.003 85.98 0 0" fill="currentColor"/>
    </symbol>
    {{-- The QR printed on every drawn card is real: it opens this website. --}}
    <symbol id="qr" viewBox="0 0 1 1"><image href="{{ site_card_qr() }}" width="1" height="1" data-card-qr/></symbol>
    <symbol id="nfc" viewBox="0 0 48 48"><path d="M14 12c6 7 6 17 0 24M22 8c9 10 9 22 0 32M30 4c12 12 12 28 0 40" fill="none" stroke="#d6001c" stroke-width="3.2" stroke-linecap="round"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 16 16"><path d="M2.5 8h10.5M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-replay" viewBox="0 0 16 16"><path d="M3 8a5 5 0 1 0 1.6-3.7M3 2.5v2.8h2.8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-check" viewBox="0 0 16 16"><path d="M3 8.5l3 3 7-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>

    <!-- Card faces, 85.6 x 54 mm at 10 units per mm -->
    <symbol id="card-black" viewBox="0 0 856 540">
      <rect width="856" height="540" rx="38" fill="#191617"/>
      <rect x="1" y="1" width="854" height="538" rx="37" fill="none" stroke="#ffffff" stroke-opacity=".07" stroke-width="2"/>
      <use href="#mark" x="58" y="56" width="74" height="74" color="#ffffff"/>
      <text x="146" y="106" fill="#ffffff" font-family="Instrument Sans, Arial, sans-serif" font-weight="600" font-size="27" letter-spacing="9">ASTREA</text>
      <use href="#nfc" x="54" y="236" width="104" height="104"/>
      <text x="62" y="404" fill="#ffffff" font-family="Instrument Sans, Arial, sans-serif" font-weight="650" font-size="40" letter-spacing="3">TAP ME</text>
      <text x="64" y="446" fill="#ffffff" fill-opacity=".62" font-family="Instrument Sans, Arial, sans-serif" font-weight="500" font-size="22" letter-spacing="6">NFC</text>
      <path d="M432 110V250M432 330V440" stroke="#ffffff" stroke-opacity=".75" stroke-width="2.5"/>
      <text x="432" y="298" fill="#ffffff" text-anchor="middle" font-family="Instrument Sans, Arial, sans-serif" font-weight="600" font-size="24" letter-spacing="2">OR</text>
      <rect x="520" y="104" width="280" height="280" rx="16" fill="#ffffff"/>
      <use href="#qr" x="540" y="124" width="240" height="240" fill="#141213"/>
      <text x="660" y="446" fill="#ffffff" text-anchor="middle" font-family="Instrument Sans, Arial, sans-serif" font-weight="650" font-size="34" letter-spacing="3">SCAN ME</text>
    </symbol>
    <symbol id="card-white" viewBox="0 0 856 540">
      <rect width="856" height="540" rx="38" fill="#fbfbf9"/>
      <rect x="1" y="1" width="854" height="538" rx="37" fill="none" stroke="#141213" stroke-opacity=".12" stroke-width="2"/>
      <use href="#mark" x="58" y="56" width="74" height="74" color="#141213"/>
      <text x="146" y="106" fill="#141213" font-family="Instrument Sans, Arial, sans-serif" font-weight="600" font-size="27" letter-spacing="9">ASTREA</text>
      <use href="#nfc" x="54" y="236" width="104" height="104"/>
      <text x="62" y="404" fill="#141213" font-family="Instrument Sans, Arial, sans-serif" font-weight="650" font-size="40" letter-spacing="3">TAP ME</text>
      <text x="64" y="446" fill="#141213" fill-opacity=".6" font-family="Instrument Sans, Arial, sans-serif" font-weight="500" font-size="22" letter-spacing="6">NFC</text>
      <path d="M432 110V250M432 330V440" stroke="#141213" stroke-opacity=".7" stroke-width="2.5"/>
      <text x="432" y="298" fill="#141213" text-anchor="middle" font-family="Instrument Sans, Arial, sans-serif" font-weight="600" font-size="24" letter-spacing="2">OR</text>
      <rect x="520" y="104" width="280" height="280" rx="16" fill="#ffffff" stroke="#141213" stroke-opacity=".14" stroke-width="2"/>
      <use href="#qr" x="540" y="124" width="240" height="240" fill="#141213"/>
      <text x="660" y="446" fill="#141213" text-anchor="middle" font-family="Instrument Sans, Arial, sans-serif" font-weight="650" font-size="34" letter-spacing="3">SCAN ME</text>
    </symbol>
  </defs>
</svg>
