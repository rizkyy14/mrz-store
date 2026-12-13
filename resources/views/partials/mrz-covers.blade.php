@php
  if (! function_exists('mrzBuildGameSvg')) {
    function mrzBuildGameSvg(string $badge, string $subtitle, string $bgA, string $bgB, string $accent, string $motif): string
    {
      $safeBadge = htmlspecialchars($badge, ENT_QUOTES, 'UTF-8');
      $safeSub = htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8');

      $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360" width="640" height="360">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bgA}"/>
      <stop offset="100%" stop-color="{$bgB}"/>
    </linearGradient>
    <radialGradient id="glow" cx="76%" cy="32%" r="55%">
      <stop offset="0%" stop-color="{$accent}" stop-opacity="0.48"/>
      <stop offset="100%" stop-color="{$accent}" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="640" height="360" fill="url(#bg)"/>
  <rect width="640" height="360" fill="url(#glow)"/>
  <g opacity="0.14" stroke="#FFFFFF" stroke-width="1.5">
    <line x1="0" y1="90" x2="640" y2="90"/>
    <line x1="0" y1="180" x2="640" y2="180"/>
    <line x1="0" y1="270" x2="640" y2="270"/>
    <line x1="160" y1="0" x2="160" y2="360"/>
    <line x1="320" y1="0" x2="320" y2="360"/>
    <line x1="480" y1="0" x2="480" y2="360"/>
  </g>
  {$motif}
  <rect x="34" y="218" width="108" height="30" rx="15" fill="{$accent}" fill-opacity="0.22" stroke="{$accent}" stroke-opacity="0.7"/>
  <text x="88" y="238" text-anchor="middle" fill="#FFFFFF" font-family="Arial, sans-serif" font-size="13" font-weight="700" letter-spacing="1.5">{$safeSub}</text>
  <text x="34" y="308" fill="#FFFFFF" font-family="Arial, sans-serif" font-size="64" font-weight="900" letter-spacing="2">{$safeBadge}</text>
</svg>
SVG;

      return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
  }

  if (! function_exists('mrzDefaultCovers')) {
    function mrzDefaultCovers(): array
    {
      static $cache = null;
      if ($cache !== null) {
        return $cache;
      }

      $cache = [
        'freefire' => mrzBuildGameSvg(
          'FF',
          'BATTLE ROYALE',
          '#1F1013',
          '#45140E',
          '#F97316',
          '<path d="M475 68 C525 118 548 164 522 222 C502 266 454 278 424 248 C398 222 408 176 438 148 C432 178 446 196 462 198 C450 154 456 108 475 68 Z" fill="#FB923C" opacity="0.85"/><path d="M476 142 C498 168 506 192 492 220 C482 240 458 244 446 228 C436 214 444 188 476 142 Z" fill="#FDE047" opacity="0.9"/>'
        ),
        'mlbb' => mrzBuildGameSvg(
          'MLBB',
          '5V5 MOBA',
          '#101736',
          '#231B4F',
          '#38BDF8',
          '<path d="M472 68 L556 106 L544 206 C538 248 506 276 472 292 C438 276 406 248 400 206 L388 106 Z" fill="#1E3A8A" stroke="#FBBF24" stroke-width="6"/><polygon points="472,102 492,158 548,162 502,196 518,250 472,218 426,250 442,196 396,162 452,158" fill="#FBBF24" opacity="0.92"/>'
        ),
        'pubg' => mrzBuildGameSvg(
          'PUBG',
          'TACTICAL',
          '#1B1B18',
          '#332B14',
          '#EAB308',
          '<path d="M398 196 C398 124 432 88 478 88 C524 88 558 124 558 196 L558 232 L398 232 Z" fill="#292524" stroke="#FACC15" stroke-width="6"/><rect x="414" y="156" width="128" height="36" rx="8" fill="#0C0A09" stroke="#FACC15" stroke-width="4"/><line x1="478" y1="62" x2="478" y2="262" stroke="#FACC15" stroke-width="2.5" opacity="0.55"/>'
        ),
        'genshin' => mrzBuildGameSvg(
          'GENSHIN',
          'OPEN WORLD',
          '#111C38',
          '#1D3B5C',
          '#67E8F9',
          '<circle cx="476" cy="176" r="88" fill="none" stroke="#BAE6FD" stroke-width="3" stroke-dasharray="10 8" opacity="0.7"/><path d="M476 66 L498 154 L586 176 L498 198 L476 286 L454 198 L366 176 L454 154 Z" fill="#E0F2FE" opacity="0.92"/><circle cx="476" cy="176" r="14" fill="#38BDF8"/>'
        ),
        'codm' => mrzBuildGameSvg(
          'CODM',
          'FPS ARENA',
          '#121619',
          '#1F2D27',
          '#34D399',
          '<circle cx="476" cy="176" r="84" fill="none" stroke="#34D399" stroke-width="5"/><circle cx="476" cy="176" r="46" fill="none" stroke="#A7F3D0" stroke-width="3" opacity="0.8"/><line x1="476" y1="66" x2="476" y2="286" stroke="#34D399" stroke-width="4"/><line x1="366" y1="176" x2="586" y2="176" stroke="#34D399" stroke-width="4"/><circle cx="476" cy="176" r="10" fill="#F8FAFC"/>'
        ),
        'efootball' => mrzBuildGameSvg(
          'eFOOTBALL',
          'FOOTBALL',
          '#0F173A',
          '#1D2B64',
          '#FACC15',
          '<circle cx="476" cy="176" r="84" fill="#1E3A8A" stroke="#FACC15" stroke-width="6"/><polygon points="476,126 518,156 502,206 450,206 434,156" fill="#FACC15" opacity="0.92"/><circle cx="476" cy="176" r="84" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-dasharray="12 10" opacity="0.45"/>'
        ),
      ];

      return $cache;
    }
  }

  if (! function_exists('mrzFallbackByGame')) {
    function mrzFallbackByGame(string $name): string
    {
      $covers = mrzDefaultCovers();
      $lower = strtolower($name);

      if (str_contains($lower, 'free') || str_contains($lower, 'ff')) {
        return $covers['freefire'];
      }
      if (str_contains($lower, 'mobile legends') || str_contains($lower, 'mlbb')) {
        return $covers['mlbb'];
      }
      if (str_contains($lower, 'pubg')) {
        return $covers['pubg'];
      }
      if (str_contains($lower, 'genshin')) {
        return $covers['genshin'];
      }
      if (str_contains($lower, 'call of duty') || str_contains($lower, 'cod')) {
        return $covers['codm'];
      }
      if (str_contains($lower, 'efootball') || str_contains($lower, 'pes')) {
        return $covers['efootball'];
      }

      $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'GM', 0, 4));
      return mrzBuildGameSvg(
        $initials,
        'GAME',
        '#141A2E',
        '#252F52',
        '#818CF8',
        '<circle cx="476" cy="176" r="76" fill="none" stroke="#818CF8" stroke-width="5"/><polygon points="476,118 524,176 476,234 428,176" fill="#A5B4FC" opacity="0.85"/>'
      );
    }
  }

  if (! function_exists('mrzResolveGameImage')) {
    function mrzResolveGameImage($game): string
    {
      $name = is_object($game) ? ($game->name ?? '') : (string) $game;
      $gameId = is_object($game) ? ($game->id ?? null) : null;

      if ($gameId !== null && class_exists(\App\Models\StoreSetting::class)) {
        $cmsCover = \App\Models\StoreSetting::getValue('game_cover_' . $gameId);
        if ($cmsCover && is_string($cmsCover)) {
          if (
            str_starts_with($cmsCover, 'http://') ||
            str_starts_with($cmsCover, 'https://') ||
            str_starts_with($cmsCover, 'data:image/')
          ) {
            return $cmsCover;
          }
          return asset('storage/' . ltrim($cmsCover, '/'));
        }
      }

      $custom = is_object($game) ? ($game->image_url ?? $game->cover_url ?? $game->image ?? null) : null;
      if ($custom && is_string($custom)) {
        if (str_starts_with($custom, 'http://') || str_starts_with($custom, 'https://')) {
          return $custom;
        }
        return asset('storage/' . ltrim($custom, '/'));
      }

      return mrzFallbackByGame($name);
    }
  }

  if (! function_exists('mrzResolveScreenshots')) {
    function mrzResolveScreenshots($listing): array
    {
      $raw = is_array($listing->screenshots ?? null) ? $listing->screenshots : [];
      $urls = collect($raw)->filter()->map(function ($path) {
        $clean = trim((string) $path);
        if (
          str_starts_with($clean, 'http://') ||
          str_starts_with($clean, 'https://') ||
          str_starts_with($clean, 'data:image/')
        ) {
          return $clean;
        }
        $relative = preg_replace('#^/?storage/#', '', ltrim($clean, '/'));
        return asset('storage/' . $relative);
      })->values()->all();

      return count($urls) ? $urls : [mrzResolveGameImage($listing->game ?? '')];
    }
  }
@endphp