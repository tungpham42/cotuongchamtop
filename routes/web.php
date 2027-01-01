<?php

use App\Models\Room;
use App\Models\User;
use App\Models\Puzzle;
use App\Models\Tournament;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PuzzleController;
use App\Http\Controllers\PayOSController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\BroadcastAuthController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminPuzzleController;
use App\Http\Controllers\AdminRoomController;
use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminGameController;
use App\Http\Controllers\AdminTournamentController;
use App\Http\Controllers\AdminTournamentParticipantController;
use App\Http\Controllers\AdminAnalyticsController;
use App\Http\Controllers\AdminMarketingController;
use App\Http\Controllers\AdminShareholderController;
use App\Http\Controllers\AdminShareholderPaymentController;
use App\Http\Controllers\AdminFinanceController;
use App\Http\Controllers\AdminCommentController;
use App\Actions\Room\GetRandomRoomAction;
use App\Actions\Room\GetRoomQueriesAction;
use App\Actions\User\GetUserQueriesAction;
use App\Actions\Puzzle\GetPuzzleQueriesAction;
use App\Actions\User\GetUserStatsAction;
use Illuminate\Http\Request;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use Spatie\Sitemap\SitemapGenerator;
use Spatie\Sitemap\Sitemap;
use Illuminate\Support\Facades\Cache;
use App\Http\Middleware\IsAdmin;

// ==========================================
// CANONICAL URL: strip the "/public" prefix
// ==========================================
// The app is meant to live at the site root (https://cotuong.top/), but when
// the web server's document root is the project folder (or a crawler/old link
// exposes it), the same pages are also reachable under /public/... .
// 301 those to the real URL so there is a single canonical address, e.g.
//   /public            -> /
//   /public/           -> /
//   /public/en/lobby   -> /en/lobby
//   /public/public/x   -> /x       (repeated prefixes collapse)
// The query string is preserved. The root .htaccess does the same redirect
// before PHP runs; this route is the fallback when requests reach Laravel
// (e.g. document root set to /public, nginx, or `php artisan serve`).
Route::match(['get', 'head'], '/public/{path?}', function (Request $request, ?string $path = null) {
    $path = ltrim(preg_replace('#^(?:public(?:/|$))+#i', '', (string) $path), '/');
    $query = $request->getQueryString();

    return redirect('/' . $path . ($query ? '?' . $query : ''), 301);
})->where('path', '.*');

Route::get('/test-redis', function () {
    if (Cache::has('browser_test')) {
        return "Loaded from Redis Cache: " . Cache::get('browser_test');
    }
    $message = "This is fresh data created at " . now();
    Cache::put('browser_test', $message, 60);
    return "Saved to Redis. Refresh the page! Data: " . $message;
});

// ==========================================
// SECRET OPS: XIANGQI ENGINE POOL CONTROL
// ==========================================
// URL:  /_ops/{XIANGQI_OPS_SECRET}/xiangqi-pool
// Set XIANGQI_OPS_SECRET in .env (24+ random chars, see config/xiangqi_ops.php).
// Without a valid secret every URL below answers 404, so the page doesn't reveal it exists.
// For a second lock, add 'auth' and IsAdmin::class to the middleware array.
$xiangqiOpsGuard = function (?string $given): void {
    $expected = (string) config('xiangqi_ops.secret');

    if (strlen($expected) < 24 || ! hash_equals($expected, (string) $given)) {
        abort(404);
    }
};

$xiangqiPoolStatus = function (): ?array {
    try {
        $status = (new \App\Services\XiangqiEngineClient())->poolStatus();

        return [
            'available' => (int) ($status['available'] ?? 0),
            'total'     => (int) ($status['total'] ?? 0),
        ];
    } catch (\Throwable $e) {
        return null;
    }
};

Route::prefix('_ops/{secret}/xiangqi-pool')
    ->name('ops.xiangqi-pool.')
    ->middleware(['throttle:40,1' /*, 'auth', IsAdmin::class */])
    ->group(function () use ($xiangqiOpsGuard, $xiangqiPoolStatus) {

        // The control page.
        Route::get('/', function (string $secret) use ($xiangqiOpsGuard, $xiangqiPoolStatus) {
            $xiangqiOpsGuard($secret);

            return response()
                ->view('ops.xiangqi-pool', [
                    'pool'      => $xiangqiPoolStatus(),
                    'statusUrl' => route('ops.xiangqi-pool.status', ['secret' => $secret]),
                    'runUrl'    => route('ops.xiangqi-pool.run', ['secret' => $secret]),
                    'command'   => 'php artisan xiangqi:pool:ensure',
                ])
                ->withHeaders([
                    'Cache-Control'   => 'no-store',
                    'X-Robots-Tag'    => 'noindex, nofollow, noarchive',
                    'Referrer-Policy' => 'no-referrer',
                ]);
        })->name('show');

        // Live worker count, polled by the page.
        Route::get('/status', function (string $secret) use ($xiangqiOpsGuard, $xiangqiPoolStatus) {
            $xiangqiOpsGuard($secret);

            $pool = $xiangqiPoolStatus();

            return response()
                ->json($pool ? ['ok' => true] + $pool : ['ok' => false])
                ->header('Cache-Control', 'no-store');
        })->name('status');

        // The button. POST only, so CSRF applies and links or crawlers can't trigger it.
        Route::post('/run', function (string $secret) use ($xiangqiOpsGuard, $xiangqiPoolStatus) {
            $xiangqiOpsGuard($secret);

            // Workers take a few seconds each to boot; don't let PHP cut the request short.
            @set_time_limit(120);

            // One run at a time (double clicks, two people, two tabs).
            $lock = Cache::lock('xiangqi-pool-ensure-web', 120);
            if (! $lock->get()) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Another run is already in progress.',
                ], 409);
            }

            $buffer   = new \Symfony\Component\Console\Output\BufferedOutput(
                \Symfony\Component\Console\Output\OutputInterface::VERBOSITY_NORMAL,
                false // no ANSI colour codes in the browser
            );
            $started  = microtime(true);
            $exitCode = 1;
            $error    = null;

            try {
                $exitCode = \Illuminate\Support\Facades\Artisan::call('xiangqi:pool:ensure', [], $buffer);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            } finally {
                $lock->release();
            }

            $output = $buffer->fetch();

            if ($error !== null) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'The command threw an exception: ' . $error,
                    'output'  => $output,
                ], 500)->header('Cache-Control', 'no-store');
            }

            return response()->json([
                'ok'          => $exitCode === 0,
                'exit_code'   => $exitCode,
                'output'      => $output,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'pool'        => $xiangqiPoolStatus(),
            ])->header('Cache-Control', 'no-store');
        })->name('run');
    });

// ==========================================
// ADMIN ROUTES
// ==========================================
Route::middleware(['auth', IsAdmin::class])->prefix('admin')->name('admin.')->group(function () {

    // Admin Dashboard
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/test', [AdminController::class, 'testEngine'])->name('test-engine');
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics');
    Route::get('/marketing', [AdminMarketingController::class, 'index'])->name('marketing');
    Route::get('/marketing/data', [AdminMarketingController::class, 'data'])->name('marketing.data');
    Route::controller(AdminFinanceController::class)->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('export', 'export')->name('export');
        Route::get('transactions', 'transactions')->name('transactions');
        Route::get('transactions/export', 'exportTransactions')->name('transactions.export');
        Route::get('transactions/{payment}', 'show')->name('show');
        Route::post('transactions/{payment}/sync', 'sync')->middleware('throttle:30,1')->name('sync');
        Route::post('sync-pending', 'syncPending')->middleware('throttle:6,1')->name('sync-pending');
    });
    // Future routes can go here (e.g., users management, tournaments approval, etc.)
    // Must be declared BEFORE the resource, otherwise "export" is treated as {user}
    Route::get('users/export', [AdminUserController::class, 'export'])->name('users.export');
    Route::resource('users', AdminUserController::class);
    Route::resource('puzzles', AdminPuzzleController::class);
    Route::resource('rooms', AdminRoomController::class);
    Route::resource('tournaments', AdminTournamentController::class);
    Route::resource('articles', AdminArticleController::class);
    Route::resource('games', AdminGameController::class)->except(['show']);
    // Comments panel moderation. The bulk delete has no {comment} segment, so it never collides with destroy.
    Route::delete('comments', [AdminCommentController::class, 'bulkDestroy'])->name('comments.bulk-destroy');
    Route::resource('comments', AdminCommentController::class);
    Route::resource('shareholders', AdminShareholderController::class);
    Route::controller(AdminShareholderPaymentController::class)->prefix('shareholder-payments')->name('shareholder-payments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        // Must stay above {payment}, otherwise "quote" is read as a payment id.
        Route::get('quote', 'quote')->name('quote');
        Route::get('{payment}', 'show')->name('show');
        Route::post('{payment}/confirm', 'confirm')->name('confirm');
        Route::post('{payment}/resend', 'resend')->name('resend');
        Route::delete('{payment}', 'destroy')->name('destroy');
    });
    Route::get('tournaments/{tournament}/participants', [AdminTournamentParticipantController::class, 'index'])->name('tournaments.participants.index');
    Route::post('tournaments/{tournament}/participants', [AdminTournamentParticipantController::class, 'store'])->name('tournaments.participants.store');
    Route::delete('tournaments/{tournament}/participants/{user}', [AdminTournamentParticipantController::class, 'destroy'])->name('tournaments.participants.destroy');
});

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
// Route::view('/admin{any}', 'admin')
//     ->where('any', '.*');
$cdnUrl = "https://cotuong.r.worldssl.net"; // url('')
$fenRegex = "[a-zA-Z0-9\-\/\s|&nbsp;]+";

// Pick the entry for $locale out of a per-locale map (titles, level labels, ...).
// A locale that has no entry yet (e.g. a newly added one) falls back to English,
// then to the default locale, so its routes still register and render instead of
// silently 404-ing or throwing "undefined array key".
$pickLocale = fn (array $map, string $locale) => $map[$locale]
    ?? $map['en']
    ?? $map[config('locales.default', 'vi')]
    ?? reset($map);
// Common function to get random room
Route::get('/test-engine', function() {
    // The old version of this route instantiated \App\Services\XiangqiEngineService
    // directly, which spawned a brand-new Pikafish process (with its ~2s+ boot
    // cost) on every single hit — the exact per-request pattern the engine-pool
    // refactor got rid of. That class no longer exists. This route now exercises
    // the actual warm worker pool through XiangqiEngineClient instead, the same
    // path XiangqiController uses, so what you see here matches production
    // behavior rather than bypassing it.
    if (app()->environment('production')) {
        abort(404);
    }

    try {
        echo "<h1>Pikafish Engine Pool Test</h1>";

        // Check if the underlying binary/network files are present at all —
        // still useful, since every worker needs these to boot.
        $enginePath = storage_path('engines/pikafish_vps');
        $networkPath = storage_path('engines/pikafish.nnue');

        echo "<p>Engine binary exists: " . (file_exists($enginePath) ? 'YES' : 'NO') . "</p>";
        echo "<p>Network file exists: " . (file_exists($networkPath) ? 'YES' : 'NO') . "</p>";

        if (file_exists($enginePath)) {
            echo "<p>Engine executable: " . (is_executable($enginePath) ? 'YES' : 'NO') . "</p>";
        }
        if (file_exists($networkPath)) {
            echo "<p>Network size: " . filesize($networkPath) . " bytes</p>";
        }

        $client = new \App\Services\XiangqiEngineClient();
        $status = $client->poolStatus();

        echo "<h2>Worker pool status</h2>";
        echo "<p>Workers available: <strong>{$status['available']} / {$status['total']}</strong></p>";

        if ($status['available'] === 0) {
            echo "<p style='color: red;'>No workers responding. Run <code>php artisan xiangqi:pool:ensure</code> "
                . "and check <code>storage/app/xiangqi/engine-*.log</code> for boot errors.</p>";
        } else {
            $fen = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR r - - 0 1';
            $start = microtime(true);
            $bestMove = $client->getBestMove($fen, 3000);
            $elapsedMs = round((microtime(true) - $start) * 1000);

            echo "<p>Best move: <strong>" . ($bestMove ?? 'NOT FOUND (fell through to fallback logic)') . "</strong></p>";
            echo "<p>FEN: " . htmlspecialchars($fen) . "</p>";
            echo "<p>Round-trip time: {$elapsedMs}ms (a cold-spawn engine would be seconds; this should be well under a second from a warm worker)</p>";
        }

        // Hitting our own HTTP API from within a route on the same request adds
        // an extra network round trip for no benefit now that the client above
        // already exercises the same code path the API route calls — dropped
        // rather than kept as dead weight.
    } catch (\Throwable $e) {
        echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
});
Route::get('/sitemap_index.xml', [SitemapController::class, 'sitemapIndex'])->name('sitemap.sitemapIndex');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-puzzles-{locale}.xml', [SitemapController::class, 'puzzles'])
    ->whereIn('locale', config('locales.supported', []))
    ->name('sitemap.puzzles');
Route::get('/sitemap-articles-{locale}.xml', [SitemapController::class, 'articles'])
    ->whereIn('locale', config('locales.supported', []))
    ->name('sitemap.articles');

// Custom route to bypass Laravel's strict auth requirement
Route::post('/custom/broadcasting/auth', [BroadcastAuthController::class, 'authenticate']);

// ==========================================
// TOURNAMENT ROUTES (Unified Localized Setup)
// ==========================================
$localizedTournamentPages = [
    // --- PUBLIC ROUTES ---
    'tournaments.index' => [
        'action' => [TournamentController::class, 'index'],
        'params' => [],
        'methods' => ['get'],
        'middleware' => [],
        'titles' => [
            'vi' => 'Danh sách Giải đấu', 'en' => 'Tournament List', 'ja' => 'トーナメント一覧', 'ko' => '토너먼트 목록', 'zh' => '锦标赛列表', 'de' => 'Turnierliste', 'fr' => 'Liste des tournois', 'es' => 'Lista de torneos', 'ru' => 'Список турниров', 'pt' => 'Lista de torneios',
        ],
    ],
    'tournaments.show' => [
        'action' => [TournamentController::class, 'show'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['get'],
        'middleware' => [],
        'titles' => [
            'vi' => 'Chi tiết Giải đấu', 'en' => 'Tournament Details', 'ja' => 'トーナメントの詳細', 'ko' => '토너먼트 세부 정보', 'zh' => '锦标赛详情', 'de' => 'Turnierdetails', 'fr' => 'Détails du tournoi', 'es' => 'Detalles del torneo', 'ru' => 'Информация о турнире', 'pt' => 'Detalhes do torneio',
        ],
    ],

    // --- AUTHENTICATED ROUTES (Player Actions) ---
    'tournaments.join' => [
        'action' => [TournamentController::class, 'join'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['post'],
        'middleware' => ['auth'],
    ],

    // --- AUTHENTICATED ROUTES (Admin Actions) ---
    'tournaments.generate' => [
        'action' => [TournamentController::class, 'generateBracket'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['post'],
        'middleware' => ['auth', 'tournament.creator'], // Protected
    ],
    'tournaments.create' => [
        'action' => [TournamentController::class, 'create'],
        'params' => [],
        'methods' => ['get'],
        'middleware' => ['auth'], // Any auth user can view create form
        'titles' => [
            'vi' => 'Tạo Giải đấu', 'en' => 'Create Tournament', 'ja' => 'トーナメント作成', 'ko' => '토너먼트 만들기', 'zh' => '创建锦标赛', 'de' => 'Turnier erstellen', 'fr' => 'Créer un tournoi', 'es' => 'Crear torneo', 'ru' => 'Создать турнир', 'pt' => 'Criar torneio',
        ],
    ],
    'tournaments.store' => [
        'action' => [TournamentController::class, 'store'],
        'params' => [],
        'methods' => ['post'],
        'middleware' => ['auth'], // Any auth user can submit new tournament
    ],
    'tournaments.edit' => [
        'action' => [TournamentController::class, 'edit'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['get'],
        'middleware' => ['auth', 'tournament.creator'], // Protected
        'titles' => [
            'vi' => 'Sửa Giải đấu', 'en' => 'Edit Tournament', 'ja' => 'トーナメント編集', 'ko' => '토너먼트 편집', 'zh' => '编辑锦标赛', 'de' => 'Turnier bearbeiten', 'fr' => 'Modifier le tournoi', 'es' => 'Editar torneo', 'ru' => 'Редактировать турнир', 'pt' => 'Editar torneio',
        ],
    ],
    'tournaments.update' => [
        'action' => [TournamentController::class, 'update'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['put'],
        'middleware' => ['auth', 'tournament.creator'], // Protected
    ],
    'tournaments.cancel' => [
        'action' => [TournamentController::class, 'cancel'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['post'],
        'middleware' => ['auth', 'tournament.creator'],
    ],
    'tournaments.destroy' => [
        'action' => [TournamentController::class, 'destroy'],
        'params' => ['slug' => '{slug}'],
        'methods' => ['delete'],
        'middleware' => ['auth', 'tournament.creator'], // Protected
    ],
];

foreach ($localizedTournamentPages as $pageKey => $page) {
    foreach (config('locales.supported', []) as $locale) {

        $methods = $page['methods'] ?? ['get'];

        $route = Route::match($methods, localized_path($pageKey, $page['params'], $locale), $page['action'])
            ->middleware("locale:{$locale}");

        // Inject the translated head title if applicable
        if (isset($page['titles'])) {
            $headTitle = $page['titles'][$locale] ?? $page['titles']['vi'];
            $route->defaults('headTitle', $headTitle);
        }

        // Apply specific middleware (like 'auth')
        if (!empty($page['middleware'])) {
            $route->middleware($page['middleware']);
        }

        // Retain original route names for the default locale to prevent component breaks.
        if ($locale === config('locales.default', 'vi')) {
            $route->name($pageKey);
        } else {
            $route->name("{$locale}.{$pageKey}");
        }
    }
}

// ==========================================
// ARTICLE ROUTES (Unified Localized Setup)
// ==========================================
// URL segments per locale live in config/locales.php -> 'paths' ('article.index',
// 'article.show'), the same place every other localized_path() key is defined —
// LocalizedUrlService::path() throws if a key isn't registered there, so both
// keys must exist in that config for this loop to work.
//
// ArticleController@index / @show already build their own view data via
// localized_page_data(), so — unlike the tournaments block above — these
// routes don't need a 'titles' map or ->defaults('headTitle', ...); the
// controller is the single source of truth for that.
foreach (config('locales.supported', []) as $locale) {

    $isDefaultLocale = $locale === config('locales.default', 'vi');

    Route::get(localized_path('article.index', [], $locale), [ArticleController::class, 'index'])
        ->middleware("locale:{$locale}")
        ->name($isDefaultLocale ? 'article.index' : "{$locale}.article.index");

    Route::get(localized_path('article.show', ['slug' => '{slug}'], $locale), [ArticleController::class, 'show'])
        ->middleware("locale:{$locale}")
        ->name($isDefaultLocale ? 'article.show' : "{$locale}.article.show");
}

// ==========================================
// GAME ROUTES (Public: browse the shared library and view a game)
// CRUD is admin-only — see Route::resource('games', ...) in the admin
// group above; that one intentionally stays unlocalized like the other
// admin resources.
//
// These two public pages follow the same Unified Localized Setup as the
// article routes above: URL segments live in config/locales.php ->
// 'paths' ('games.library', 'games.show'). 'library' is registered
// before 'show' for each locale so the literal '.../thu-vien' segment
// is matched before the '{slug}' wildcard ever gets a chance to swallow
// it.
// ==========================================
foreach (config('locales.supported', []) as $locale) {
    Route::get(localized_path('games.library', [], $locale), [GameController::class, 'library'])
        ->middleware("locale:{$locale}");

    Route::get(localized_path('games.show', ['slug' => '{slug}'], $locale), [GameController::class, 'show'])
        ->middleware("locale:{$locale}");
}

Route::post('/startTimer/{roomCode}/{player}', [RoomController::class, 'startTimer']);
Route::post('/switchTurn/{roomCode}', [RoomController::class, 'switchTurn']);
Route::get('/getTime/{roomCode}', [RoomController::class, 'getTime']);
Route::post('/saveTime/{roomCode}', [RoomController::class, 'saveTime']);
// Route::post('/startMatch/{roomCode}', [RoomController::class, 'startMatch'])->name('startMatch');

// ==========================================
// UNIFIED MATCHMAKING ROUTES (Guests & Auth)
// ==========================================
Route::post('/match/find', [RoomController::class, 'findMatch'])->name('match.find');
Route::get('/match/status', [RoomController::class, 'checkMatchStatus'])->name('match.status');

Route::get('/getUserPuzzlesTemplate', function(){
    return view('layouts.partials.userPuzzles')->render();
});

Route::get('/rooms', function () {
    return redirect('/lobby', 301);
});
Route::get('/forum', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/forum/', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/forum/{wildcard}', function ($wildcard) {
    return redirect('/sanh-cho', 301);
})->where(['wildcard' => ".*"]);

Route::get('/choi-co-tuong', function () {
    return redirect('', 301);
});
Route::get('/wp-admin', function () {
    return redirect('', 301);
});
Route::get('/wp-json', function () {
    return redirect('', 301);
});
Route::get('/cothe', function () {
    return redirect('/co-the', 301);
});
Route::get('/danh-sach-phong', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/phong', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/danh-sach', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/danhsach', function () {
    return redirect('/sanh-cho', 301);
});
Route::get('/setup', function () {
    return redirect('/puzzle', 301);
});
Route::get('/set-up', function () {
    return redirect('/puzzle', 301);
});
Route::get('/choi-voi-may/de-nhat', function () {
    return redirect('/de-nhat', 301);
});
Route::get('/choi-voi-may/moi-choi', function () {
    return redirect('/moi-choi', 301);
});
Route::get('/choi-voi-may/de', function () {
    return redirect('/de-dang', 301);
});
Route::get('/choi-voi-may/binh-thuong', function () {
    return redirect('/binh-thuong', 301);
});
Route::get('/choi-voi-may/kho', function () {
    return redirect('/kho', 301);
});
Route::get('/choi-voi-may/kho-nhat', function () {
    return redirect('/kho-nhat', 301);
});
Route::get('/play-with-ai', function () {
    return redirect('/en', 301);
});
Route::get('/play-with-ai/easiest', function () {
    return redirect('/easiest', 301);
});
Route::get('/play-with-ai/newbie', function () {
    return redirect('/newbie', 301);
});
Route::get('/play-with-ai/easy', function () {
    return redirect('/easy', 301);
});
Route::get('/play-with-ai/normal', function () {
    return redirect('/normal', 301);
});
Route::get('/play-with-ai/hard', function () {
    return redirect('/hard', 301);
});
Route::get('/play-with-ai/hardest', function () {
    return redirect('/hardest', 301);
});

$localizedRoomPages = [
    'room.host' => [
        'view' => 'roomHost',
        'titles' => [
            'vi' => fn($code) => 'Chủ phòng - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Host - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => 'ホスト - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '주인 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '主办 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Gastgeber - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Hôte - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Anfitrión - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Хозяин - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Anfitrião - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
    'room.guest' => [
        'view' => 'roomGuest',
        'titles' => [
            'vi' => fn($code) => 'Khách - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Guest - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => 'ゲスト - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '손님 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '客人 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Gast - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Invité - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Invitado - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Гость - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Convidado - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
    'room.random' => [
        'view' => 'roomRandom',
        'titles' => [
            'vi' => fn($code) => 'Ngẫu nhiên - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Random - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => 'ランダム - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '무작위의 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '随机的 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Zufällig - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Aléatoire - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Aleatorio - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Случайный - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Aleatório - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
    'room.watch' => [
        'view' => 'roomWatch',
        'titles' => [
            'vi' => fn($code) => 'Theo dõi - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Watch - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => '見る - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '보다 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '看 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Zuschauen - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Observer - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Observar - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Наблюдать - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Assistir - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
    'room.red' => [
        'view' => 'roomRed',
        'titles' => [
            'vi' => fn($code) => 'Bên đỏ - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Red side - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => '赤 - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '빨간 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '红方 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Rote Seite - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Camp rouge - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Lado rojo - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Красные - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Lado vermelho - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
    'room.black' => [
        'view' => 'roomBlack',
        'titles' => [
            'vi' => fn($code) => 'Bên đen - Phòng: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'en' => fn($code) => 'Black side - Room: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ja' => fn($code) => '黒 - ルーム: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ko' => fn($code) => '검은색 - 방: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'zh' => fn($code) => '黑边 - 房间：'.app(GetRoomQueriesAction::class)->getRoomName($code),
            'de' => fn($code) => 'Schwarze Seite - Raum: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'fr' => fn($code) => 'Camp noir - Salon : '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'es' => fn($code) => 'Lado negro - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'ru' => fn($code) => 'Чёрные - Комната: '.app(GetRoomQueriesAction::class)->getRoomName($code),
            'pt' => fn($code) => 'Lado preto - Sala: '.app(GetRoomQueriesAction::class)->getRoomName($code),
        ],
    ],
];

foreach ($localizedRoomPages as $pageKey => $roomPage) {
    foreach (config('locales.supported', []) as $locale) {
        $titleFor = $pickLocale($roomPage['titles'], $locale);

        $handler = function($code) use ($pageKey, $roomPage, $locale, $titleFor) {
            $room = Room::firstWhere('code', $code);
            if (!$room) {
                abort(404);
            }

            // --- CANONICAL URL: Cờ úp rooms (and only they) carry the Cờ úp prefix ---
            $routeKey = room_page_key($pageKey, $room);
            $path = localized_path($routeKey, ['code' => $code], $locale);

            if (trim(request()->decodedPath(), '/') !== trim($path, '/')) {
                $query = request()->getQueryString();

                // 307 keeps the method and body of a POST
                return redirect()->to($path . ($query ? "?{$query}" : ''), request()->isMethod('get') ? 302 : 307);
            }

            // --- ANTI-CHEAT: Prevent re-entering finished rooms as a player ---
            if (!is_null($room->result)) {
                if (in_array($pageKey, ['room.host', 'room.guest', 'room.red', 'room.black', 'room.random'])) {
                    return redirect()->to(localized_path(room_page_key('room.watch', $room), ['code' => $code], $locale));
                }
            }

            // --- ANTI-CHEAT: Prevent re-entering finished tournament rooms as a player ---
            if (!is_null($room->tournament_id) && !is_null($room->result)) {
                if (in_array($pageKey, ['room.host', 'room.guest', 'room.red', 'room.black', 'room.random'])) {
                    abort(403, __('Trận đấu giải này đã kết thúc. Bạn chỉ có thể xem lại ở chế độ theo dõi.'));
                }
            }

            // --- ANTI-CHEAT: Prevent URL manipulation to join specific sides ---
            if (isset($room->host_id)) {
                // Block unauthorized access to the Red/Host side
                if (in_array($pageKey, ['room.host', 'room.red'])) {
                    if (!auth()->check() || auth()->id() != $room->host_id) {
                        abort(403, __('Bạn không có quyền truy cập vào phe Đỏ / Chủ phòng.'));
                    }
                }
                // Block unauthorized access to the Black/Guest side
                elseif (in_array($pageKey, ['room.guest', 'room.black'])) {
                    if (!auth()->check() || auth()->id() != $room->guest_id) {
                        abort(403, __('Bạn không có quyền truy cập vào phe Đen / Khách.'));
                    }
                }
            }

            $view = $roomPage['view'];
            $data = [
                'headTitle' => $titleFor($code),
                'bodyClass' => 'room',
                'randomRoom' => app(GetRandomRoomAction::class)->execute(),
                'roomCode' => $code,
                'room' => $room,
                'cdnUrl' => url(''),
            ];

            return view($view, localized_page_data($routeKey, $locale, $data, ['code' => $code]));
        };

        // The plain path and its Cờ úp twin; the handler redirects to the one that fits the room.
        foreach ([$pageKey, "{$pageKey}.hidden"] as $key) {
            Route::match(['get', 'post'], localized_path($key, ['code' => '{code}'], $locale), $handler)
                ->middleware("locale:{$locale}");
        }
    }
}



// Route::group(['prefix' => 'admin'], function () {
//     Voyager::routes();
// });

// Loop through supported locales to dynamically generate DataTables endpoints
foreach (config('locales.supported', []) as $locale) {
    $ucLocale = ucfirst($locale);

    Route::get("/puzzles/{$locale}", [PuzzleController::class, 'getPuzzlesData'])
        ->name("puzzles{$ucLocale}.list")
        ->middleware("locale:{$locale}");

    Route::get("/users/{$locale}", [UserController::class, 'getUsersData'])
        ->name("users{$ucLocale}.list")
        ->middleware("locale:{$locale}");

    Route::get("/rooms/{$locale}", [RoomController::class, 'getRoomsData'])
        ->name("rooms{$ucLocale}.list")
        ->middleware("locale:{$locale}");
}
// Auth::routes();

// Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::get('/home', function () {
    return redirect('/thi-dau', 301);
});

// ==========================================
// LOCALIZED APP PAGES (Dashboard, History, Profile, etc.)
// ==========================================
$localizedAppPages = [
    'app.dashboard' => [
        'view' => 'app/home',
        'middleware' => [],
        'titles' => ['vi' => 'Thi đấu', 'en' => 'Compete', 'ja' => '競技', 'ko' => '경쟁', 'zh' => '竞争', 'de' => 'Wettkampf', 'fr' => 'Compétition', 'es' => 'Competir', 'ru' => 'Соревнование', 'pt' => 'Competir'],
        // We use closures for data so DB queries don't run on route registration
        'data' => fn() => [
            'bodyClass' => 'dashboard',
            'matchUsers' => app(GetUserQueriesAction::class)->getMatchUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'playingRooms' => app(GetRoomQueriesAction::class)->getPlayingRooms(hidden_pieces_tab()),
            'playedRooms' => app(GetRoomQueriesAction::class)->getPlayedRooms(hidden_pieces_tab()),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'onlinePlayers' => app(GetUserStatsAction::class)->getOnlinePlayersCount()
        ]
    ],
    'app.history' => [
        'view' => 'app/history',
        'middleware' => [],
        'titles' => ['vi' => 'Lịch sử thi đấu', 'en' => 'Match History', 'ja' => '対戦履歴', 'ko' => '경기 기록', 'zh' => '比赛历史', 'de' => 'Spielverlauf', 'fr' => 'Historique des parties', 'es' => 'Historial de partidas', 'ru' => 'История матчей', 'pt' => 'Histórico de partidas'],
        'data' => fn() => [
            'bodyClass' => 'dashboard',
            'matchUsers' => app(GetUserQueriesAction::class)->getMatchUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'playingRooms' => app(GetRoomQueriesAction::class)->getPlayingRooms(hidden_pieces_tab()),
            'playedRooms' => app(GetRoomQueriesAction::class)->getPlayedRooms(hidden_pieces_tab()),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers()
        ]
    ],
    'app.ranking' => [
        'view' => 'app/ranking',
        'middleware' => [],
        'titles' => ['vi' => 'Bảng xếp hạng', 'en' => 'Ranking', 'ja' => 'ランキング', 'ko' => '순위표', 'zh' => '排行榜', 'de' => 'Rangliste', 'fr' => 'Classement', 'es' => 'Clasificación', 'ru' => 'Рейтинг', 'pt' => 'Classificação'],
        'data' => fn() => [
            'bodyClass' => 'trophy dashboard',
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers()
        ]
    ],
    'app.password' => [
        'view' => 'app/changePassword',
        'middleware' => ['auth'],
        'titles' => ['vi' => 'Đổi mật khẩu', 'en' => 'Change Password', 'ja' => 'パスワード変更', 'ko' => '비밀번호 변경', 'zh' => '更改密码', 'de' => 'Passwort ändern', 'fr' => 'Changer le mot de passe', 'es' => 'Cambiar contraseña', 'ru' => 'Изменить пароль', 'pt' => 'Alterar senha'],
        'data' => fn() => [
            'bodyClass' => 'player profile',
            'player' => Auth::user(),
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'playerRooms' => app(GetRoomQueriesAction::class)->getPlayerRooms(Auth::user()->id, hidden_pieces_tab())
        ]
    ],
    'app.name' => [
        'view' => 'app/changeName',
        'middleware' => ['auth'],
        'titles' => ['vi' => 'Đổi tên', 'en' => 'Change Name', 'ja' => '名前変更', 'ko' => '이름 변경', 'zh' => '更改名称', 'de' => 'Namen ändern', 'fr' => 'Changer le nom', 'es' => 'Cambiar nombre', 'ru' => 'Изменить имя', 'pt' => 'Alterar nome'],
        'data' => fn() => [
            'bodyClass' => 'player profile',
            'player' => Auth::user(),
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'playerRooms' => app(GetRoomQueriesAction::class)->getPlayerRooms(Auth::user()->id, hidden_pieces_tab())
        ]
    ],
    'app.ui' => [
        'view' => 'app/changeUi',
        'middleware' => ['auth'],
        'titles' => ['vi' => 'Đổi giao diện', 'en' => 'Change UI', 'ja' => 'UI変更', 'ko' => 'UI 변경', 'zh' => '更改界面', 'de' => 'Oberfläche ändern', 'fr' => 'Changer l\'interface', 'es' => 'Cambiar interfaz', 'ru' => 'Изменить интерфейс', 'pt' => 'Alterar tema'],
        'data' => fn() => [
            'bodyClass' => 'player profile',
            'player' => Auth::user(),
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'playerRooms' => app(GetRoomQueriesAction::class)->getPlayerRooms(Auth::user()->id, hidden_pieces_tab())
        ]
    ],
    'app.vip' => [
        'view' => 'vip',
        'middleware' => [],
        'titles' => [
            'vi' => 'Nâng cấp VIP - Kỳ Thủ Hoàng Gia',
            'en' => 'Upgrade VIP - Royal Xiangqi Master',
            'ja' => 'VIPアップグレード - ロイヤルマスター',
            'ko' => 'VIP 업그레이드 - 로열 마스터',
            'zh' => 'VIP升级 - 皇家棋手',
            'de' => 'VIP-Upgrade - Königlicher Meister',
            'fr' => 'Mise à niveau VIP - Maître Royal',
            'es' => 'Actualización VIP - Maestro Real',
            'ru' => 'VIP Обновление - Королевский Мастер',
            'pt' => 'Upgrade VIP - Mestre Real',
        ],
        'data' => fn() => [
            'bodyClass' => 'vip-pricing vip',
            'plans' => config('payos.plans', []),
            'user' => Auth::user(),
        ]
    ],
    'app.profile' => [
        'view' => 'app/player',
        'middleware' => ['auth'],
        'titles' => ['vi' => 'Hồ sơ của tôi', 'en' => 'My Profile', 'ja' => 'マイプロフィール', 'ko' => '내 프로필', 'zh' => '我的资料', 'de' => 'Mein Profil', 'fr' => 'Mon profil', 'es' => 'Mi perfil', 'ru' => 'Мой профиль', 'pt' => 'Meu perfil'],
        'data' => fn() => [
            'bodyClass' => 'player profile',
            'player' => Auth::user(),
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'playerRooms' => app(GetRoomQueriesAction::class)->getPlayerRooms(Auth::user()->id, hidden_pieces_tab())
        ]
    ],
    'search' => [
        'view' => 'app/search',
        'middleware' => [],
        'titles' => ['vi' => 'Tìm kiếm', 'en' => 'Search', 'ja' => '検索', 'ko' => '검색', 'zh' => '搜索', 'de' => 'Suche', 'fr' => 'Recherche', 'es' => 'Buscar', 'ru' => 'Поиск', 'pt' => 'Pesquisar'],
        'data' => fn() => [
            'bodyClass' => 'search dashboard',
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'results' => request('query')
                ? User::where('name', 'LIKE', '%'.request('query').'%')
                ->orWhere('email', 'LIKE', '%'.request('query').'%')
                ->paginate(10)
                ->appends(['query' => request('query')])
                : null
        ]
    ],
];

// 1. Loop through static unparameterized app pages
foreach ($localizedAppPages as $pageKey => $pageSettings) {
    foreach (config('locales.supported', []) as $locale) {
        $route = Route::get(localized_path($pageKey, [], $locale), function () use ($pageKey, $locale, $pageSettings) {

            $data = $pageSettings['data'](); // Execute closure for fresh DB results
            $data['headTitle'] = $pageSettings['titles'][$locale] ?? $pageSettings['titles']['vi'];

            return view($pageSettings['view'], localized_page_data($pageKey, $locale, $data));
        })->middleware("locale:{$locale}");

        if (!empty($pageSettings['middleware'])) {
            $route->middleware($pageSettings['middleware']);
        }
    }
}

// ==========================================
// LOCALIZED SETTING PAGES (Form Actions)
// ==========================================
$localizedSettingPages = [
    'change.password' => [
        'action' => [UserController::class, 'changePassword'],
    ],
    'change.name' => [
        'action' => [UserController::class, 'changeName'],
    ],
    'change.ui' => [
        'action' => [UserController::class, 'changeUserInterface'],
    ],
    'profile.picture.upload' => [
        'action' => [UserController::class, 'uploadProfilePicture'],
    ],
    'profile.picture.remove' => [
        'action' => [UserController::class, 'removeProfilePicture'],
    ],
];

foreach ($localizedSettingPages as $pageKey => $page) {
    foreach (config('locales.supported', []) as $locale) {
        // We use POST since these are form submission actions
        // Added 'auth' to the middleware array to protect all settings routes
        $route = Route::post(localized_path($pageKey, [], $locale), $page['action'])
            ->middleware(['auth', "locale:{$locale}"]);

        // Retain original route names for the default locale to prevent blade component breaks
        if ($locale === config('locales.default', 'vi')) {
            $route->name($pageKey);
        } else {
            $route->name("{$locale}.{$pageKey}");
        }
    }
}

// 2. Localized Parameterized Route (Player Profile by ID)
$localizedPlayerPages = [
    'app.player' => [
        'view' => 'app/player',
        'titles' => [
            'vi' => fn($id) => 'Hồ sơ kỳ thủ "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'en' => fn($id) => 'Player Profile "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'ja' => fn($id) => 'プレイヤープロフィール "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'ko' => fn($id) => '플레이어 프로필 "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'zh' => fn($id) => '玩家资料 "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'de' => fn($id) => 'Spielerprofil "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'fr' => fn($id) => 'Profil du joueur "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'es' => fn($id) => 'Perfil del jugador "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'ru' => fn($id) => 'Профиль игрока "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
            'pt' => fn($id) => 'Perfil do jogador "' . app(GetUserQueriesAction::class)->getUserName($id) . '"',
        ],
    ]
];

foreach (config('locales.supported', []) as $locale) {
    $titleFor = $pickLocale($localizedPlayerPages['app.player']['titles'], $locale);

    Route::match(['get', 'post'], localized_path('app.player', ['id' => '{id}'], $locale), function ($id) use ($locale, $localizedPlayerPages, $titleFor) {

        $pageSettings = $localizedPlayerPages['app.player'];
        $data = [
            'headTitle' => $titleFor($id),
            'bodyClass' => 'player dashboard',
            'player' => User::firstWhere('id', $id),
            'users' => app(GetUserQueriesAction::class)->getUsers(),
            'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
            'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers(),
            'playerRooms' => app(GetRoomQueriesAction::class)->getPlayerRooms($id, hidden_pieces_tab())
        ];

        return view($pageSettings['view'], localized_page_data('app.player', $locale, $data, ['id' => $id]));
    })->middleware("locale:{$locale}");
}

// Ensure this single standalone route stays as it acts as an internal API/Partial endpoint
Route::get('/rankTableHtml', function() {
    return view('layout/partials/app/rankTableHtml', [
        'users' => app(GetUserQueriesAction::class)->getUsers(),
        'matchRooms' => app(GetRoomQueriesAction::class)->getMatchRooms(),
        'rankUsers' => app(GetUserQueriesAction::class)->getRankUsers()
    ]);
});

// ==========================================
// LOCALIZED AUTH PAGES
// ==========================================
$localizedAuthPages = [
    'login' => [
        'action' => 'Auth\LoginController@showLoginForm',
        'params' => [],
        'titles' => [
            'vi' => 'Đăng nhập',
            'en' => 'Login',
            'ja' => 'ログイン',
            'ko' => '로그인',
            'zh' => '登录',
            'de' => 'Anmelden',
            'fr' => 'Connexion',
            'es' => 'Iniciar sesión',
            'ru' => 'Вход',
            'pt' => 'Entrar',
        ],
    ],
    'register' => [
        'action' => 'Auth\RegisterController@showRegistrationForm',
        'params' => [],
        'titles' => [
            'vi' => 'Đăng ký',
            'en' => 'Register',
            'ja' => '登録',
            'ko' => '회원가입',
            'zh' => '注册',
            'de' => 'Registrieren',
            'fr' => 'Inscription',
            'es' => 'Registrarse',
            'ru' => 'Регистрация',
            'pt' => 'Cadastrar-se',
        ],
    ],
    'password.request' => [
        'action' => 'Auth\ForgotPasswordController@showLinkRequestForm',
        'params' => [],
        'titles' => [
            'vi' => 'Quên mật khẩu',
            'en' => 'Forgot Password',
            'ja' => 'パスワードを忘れた場合',
            'ko' => '비밀번호 찾기',
            'zh' => '忘记密码',
            'de' => 'Passwort vergessen',
            'fr' => 'Mot de passe oublié',
            'es' => 'Contraseña olvidada',
            'ru' => 'Забыли пароль',
            'pt' => 'Esqueci a senha',
        ],
    ],
    'password.create' => [
        'action' => 'Auth\ForgotPasswordController@showLinkRequestForm',
        'params' => [],
        'titles' => [
            'vi' => 'Tạo mật khẩu',
            'en' => 'Create Password',
            'ja' => 'パスワード作成',
            'ko' => '비밀번호 생성',
            'zh' => '创建密码',
            'de' => 'Passwort erstellen',
            'fr' => 'Créer un mot de passe',
            'es' => 'Crear contraseña',
            'ru' => 'Создать пароль',
            'pt' => 'Criar senha',
        ],
    ],
    'password.reset' => [
        'action' => 'Auth\ResetPasswordController@showResetForm',
        'params' => ['token' => '{token}'],
        'titles' => [
            'vi' => 'Đặt lại mật khẩu',
            'en' => 'Reset Password',
            'ja' => 'パスワードリセット',
            'ko' => '비밀번호 재설정',
            'zh' => '重置密码',
            'de' => 'Passwort zurücksetzen',
            'fr' => 'Réinitialiser le mot de passe',
            'es' => 'Restablecer contraseña',
            'ru' => 'Сбросить пароль',
            'pt' => 'Redefinir senha',
        ],
    ],
];

foreach ($localizedAuthPages as $pageKey => $page) {
    foreach (config('locales.supported', []) as $locale) {
        $headTitle = $page['titles'][$locale] ?? $page['titles']['vi'];

        $route = Route::get(localized_path($pageKey, $page['params'], $locale), $page['action'])
            ->middleware("locale:{$locale}")
            ->defaults('headTitle', $headTitle);

        // Retain original route names for the default locale to prevent Auth component breaks.
        // For localized versions, prefix them with the locale.
        if ($locale === config('locales.default', 'vi')) {
            $route->name($pageKey);
        } else {
            $route->name("{$locale}.{$pageKey}");
        }
    }
}

// ==========================================
// LOCALIZED AUTH ACTION PAGES (Form Submissions)
// ==========================================
$localizedAuthActionUrls = [
    'logout' => [
        'action' => [LoginController::class, 'logout'],
    ],
    'login' => [
        'action' => 'Auth\LoginController@login',
    ],
    'register' => [
        'action' => 'Auth\RegisterController@register',
    ],
    'password.email' => [
        'action' => 'Auth\ForgotPasswordController@sendResetLinkEmail',
    ],
    'password.update' => [
        'action' => 'Auth\ResetPasswordController@reset',
    ],
];

foreach ($localizedAuthActionUrls as $pageKey => $page) {
    foreach (config('locales.supported', []) as $locale) {

        $route = Route::post(localized_path($pageKey, [], $locale), $page['action'])
            ->middleware("locale:{$locale}");

        // Differentiate POST route names for 'login' and 'register' to prevent collisions with GET routes
        $routeName = in_array($pageKey, ['login', 'register']) ? "{$pageKey}.post" : $pageKey;

        if ($locale === config('locales.default', 'vi')) {
            $route->name($routeName);
        } else {
            $route->name("{$locale}.{$routeName}");
        }
    }
}

Route::middleware('auth')->post('/payos/standard', [PayOSController::class, 'createStandard'])->name('payos.standard');
Route::get('/payos/return', [PayOSController::class, 'handleReturn'])->name('payos.return');
Route::get('/payos/cancel', [PayOSController::class, 'handleCancel'])->name('payos.cancel');
Route::post('/payos/webhook', [PayOSController::class, 'webhook'])->name('payos.webhook');

Route::post('auth/google/onetap', [AuthController::class, 'handleOneTapCallback'])->name('login.google.onetap');

Route::get('/auth/facebook', 'Auth\LoginController@redirectToFacebook');
Route::get('/auth/facebook/callback', 'Auth\LoginController@handleFacebookCallback');

Route::get('/auth/google', 'Auth\LoginController@redirectToGoogle');
Route::get('/auth/google/callback', 'Auth\LoginController@handleGoogleCallback');

Route::get('/auth/github', 'Auth\LoginController@redirectToGithub');
Route::get('/auth/github/callback', 'Auth\LoginController@handleGithubCallback');

Route::get('/auth/linkedin', 'Auth\LoginController@redirectToLinkedin');
Route::get('/auth/linkedin/callback', 'Auth\LoginController@handleLinkedinCallback');

Route::get('/auth/gitlab', 'Auth\LoginController@redirectToGitlab');
Route::get('/auth/gitlab/callback', 'Auth\LoginController@handleGitlabCallback');

Route::get('/auth/bitbucket', 'Auth\LoginController@redirectToBitbucket');
Route::get('/auth/bitbucket/callback', 'Auth\LoginController@handleBitbucketCallback');

Route::get('/auth/zalo', 'Auth\LoginController@redirectToZalo');
Route::get('/auth/zalo/callback', 'Auth\LoginController@handleZaloCallback');


// ==========================================
// LOCALIZED HUMAN PAGES (Play alone)
// ==========================================
$localizedHumanPages = [
    'human.play' => [
        'bodyClass' => 'home',
        'titles' => [
            'vi' => 'Chơi một mình',
            'en' => 'Play alone',
            'ja' => '一人で遊ぶ',
            'ko' => '혼자 놀다',
            'zh' => '独处',
            'de' => 'Alleine spielen',
            'fr' => 'Jouer seul',
            'es' => 'Jugar solo',
            'ru' => 'Играть одному',
            'pt' => 'Jogar sozinho',
        ]
    ]
];

foreach (config('locales.supported', []) as $locale) {
    $title = $pickLocale($localizedHumanPages['human.play']['titles'], $locale);

    Route::match(['get', 'post'], localized_path('human.play', [], $locale), function () use ($locale, $title) {
        return view('human', localized_page_data('human.play', $locale, [
            'headTitle' => $title,
            'bodyClass' => 'home',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''),
        ]));
    })->middleware("locale:{$locale}");
}

Route::match(['get', 'post'], '/thach-dau/{board}', function ($board) {
    return view('puzzleCompete', ['headTitle' => 'Thách đấu', 'bodyClass' => 'puzzle dashboard', 'board' => $board, 'randomRoom' => app(GetRandomRoomAction::class)->execute(), 'roomCode' => '', 'cdnUrl' => url(''), 'langViUrl' => '/', 'langEnUrl' => '/en', 'langJaUrl' => '/ja', 'langKoUrl' => '/ko', 'langZhUrl' => '/zh', 'langUrls' => localized_alternate_paths('home'), 'canonicalUrl' => '/thach-dau/'.$board]);
})->where(['board' => $fenRegex]);

// Define the titles for your puzzle rating routes
$localizedPuzzleRatingPages = [
    'puzzle.rating' => [
        'titles' => [
            'vi' => 'Thế cờ',
            'en' => 'Puzzle',
            'ja' => 'パズル',
            'ko' => '퍼즐',
            'zh' => '谜',
            'de' => 'Rätsel',
            'fr' => 'Problème',
            'es' => 'Problema',
            'ru' => 'Задача',
            'pt' => 'Problema',
        ]
    ]
];

foreach (config('locales.supported', []) as $locale) {
    $title = $pickLocale($localizedPuzzleRatingPages['puzzle.rating']['titles'], $locale);

    Route::match(['get', 'post'], localized_path('puzzle.rating', ['slug' => '{slug}'], $locale), function ($slug) use ($locale, $title) {
        $puzzle = Puzzle::where('slug', $slug)->firstOrFail();

        $headTitle = $puzzle->name ? $title . ' "' . $puzzle->name . '"' : $title;

        return view('puzzleRating', localized_page_data('puzzle.rating', $locale, [
            'headTitle' => $headTitle,
            'bodyClass' => 'puzzle dashboard',
            'puzzle' => $puzzle,
            'name' => $puzzle->name,
            'slug' => $puzzle->slug,
            'fen' => $puzzle->fen,
            'description' => $puzzle->description,
            'isPublic' => $puzzle->is_public,
            'reactions' => [
                'likes' => $puzzle->likes_count,
                'hard' => $puzzle->hard_count,
                'unsolved' => $puzzle->unsolved_count,
                'rating' => $puzzle->rating,
            ],
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''), // Retained here as it relies on the dynamic url() helper
        ], ['slug' => $puzzle->slug]));
    })->middleware("locale:{$locale}");
}

Route::match(['get', 'post'], '/getUserPuzzlesTemplate', function(){
    return view('layouts.partials.userPuzzles')->render();
});

// ==========================================
// LOCALIZED PUZZLE PAGES (Setup & Board)
// ==========================================
$localizedPuzzlePages = [
    'puzzle.setup' => [
        'bodyClass' => 'puzzle setup',
        'titles' => [
            'vi' => 'Xếp bàn cờ thế',
            'en' => 'Set up the puzzle',
            'ja' => 'パズルを組み立てる',
            'ko' => '퍼즐',
            'zh' => '谜',
            'de' => 'Rätsel aufstellen',
            'fr' => 'Composer le problème',
            'es' => 'Preparar el problema',
            'ru' => 'Расставить задачу',
            'pt' => 'Montar o problema',
        ]
    ],
    'puzzle.board' => [
        'bodyClass' => 'puzzle dashboard',
        'titles' => [
            'vi' => 'Bàn cờ thế',
            'en' => 'Puzzle',
            'ja' => 'パズル',
            'ko' => '퍼즐',
            'zh' => '谜',
            'de' => 'Rätsel',
            'fr' => 'Problème',
            'es' => 'Problema',
            'ru' => 'Задача',
            'pt' => 'Problema',
        ]
    ]
];

// 1. Puzzle Setup (Empty Board)
foreach (config('locales.supported', []) as $locale) {
    $title = $pickLocale($localizedPuzzlePages['puzzle.setup']['titles'], $locale);

    Route::match(['get', 'post'], localized_path('puzzle.setup', [], $locale), function () use ($locale, $title) {
        return view('puzzle', localized_page_data('puzzle.setup', $locale, [
            'headTitle' => $title,
            'bodyClass' => 'puzzle setup',
            'board' => '',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''),
        ]));
    })->middleware("locale:{$locale}");
}

// 2. Puzzle Board (With FEN/Board string)
foreach (config('locales.supported', []) as $locale) {
    $title = $pickLocale($localizedPuzzlePages['puzzle.board']['titles'], $locale);

    Route::match(['get', 'post'], localized_path('puzzle.board', ['board' => '{board}'], $locale), function ($board) use ($locale, $title) {
        return view('puzzle', localized_page_data('puzzle.board', $locale, [
            'headTitle' => $title,
            'bodyClass' => 'puzzle dashboard',
            'board' => $board,
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''),
        ], ['board' => $board]));
    })->where(['board' => $fenRegex])->middleware("locale:{$locale}");
}

// ==========================================
// LOCALIZED FEN BOARD & BOARD AI PAGES
// ==========================================
$localizedBoardPages = [
    'board.self' => [
        'view' => 'board',
        'titles' => [
            'vi' => 'Bàn cờ tự giải',
            'en' => 'Board',
            'ja' => 'ボード',
            'ko' => '보드',
            'zh' => '板',
            'de' => 'Brett',
            'fr' => 'Plateau',
            'es' => 'Tablero',
            'ru' => 'Доска',
            'pt' => 'Tabuleiro',
        ],
    ],
    'board.ai.easiest' => [
        'view' => 'boardAi',
        'level' => '1',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ dễ nhất', 'levelTxt' => 'Dễ nhất'],
            'en' => ['title' => 'Easiest board', 'levelTxt' => 'Easiest'],
            'ja' => ['title' => '最も簡単なボード', 'levelTxt' => '最も簡単'],
            'ko' => ['title' => '가장 쉬운 보드', 'levelTxt' => '가장 쉬운'],
            'zh' => ['title' => '最简单的板', 'levelTxt' => '最容易的'],
            'de' => ['title' => 'Einfachstes Brett', 'levelTxt' => 'Am einfachsten'],
            'fr' => ['title' => 'Plateau le plus facile', 'levelTxt' => 'Le plus facile'],
            'es' => ['title' => 'Tablero más fácil', 'levelTxt' => 'Más fácil'],
            'ru' => ['title' => 'Самая лёгкая доска', 'levelTxt' => 'Самый лёгкий'],
            'pt' => ['title' => 'Tabuleiro mais fácil', 'levelTxt' => 'Mais fácil'],
        ],
    ],
    'board.ai.newbie' => [
        'view' => 'boardAi',
        'level' => '1',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ mới chơi', 'levelTxt' => 'Mới chơi'],
            'en' => ['title' => 'Newbie board', 'levelTxt' => 'Newbie'],
            'ja' => ['title' => '初心者ボード', 'levelTxt' => '初心者'],
            'ko' => ['title' => '뉴비 보드', 'levelTxt' => '뉴비'],
            'zh' => ['title' => '新手板', 'levelTxt' => '新手'],
            'de' => ['title' => 'Anfängerbrett', 'levelTxt' => 'Anfänger'],
            'fr' => ['title' => 'Plateau débutant', 'levelTxt' => 'Débutant'],
            'es' => ['title' => 'Tablero para novatos', 'levelTxt' => 'Novato'],
            'ru' => ['title' => 'Доска для новичков', 'levelTxt' => 'Новичок'],
            'pt' => ['title' => 'Tabuleiro para iniciantes', 'levelTxt' => 'Iniciante'],
        ],
    ],
    'board.ai.easy' => [
        'view' => 'boardAi',
        'level' => '2',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ dễ dàng', 'levelTxt' => 'Dễ dàng'],
            'en' => ['title' => 'Easy board', 'levelTxt' => 'Easy'],
            'ja' => ['title' => 'イージーボード', 'levelTxt' => '簡単'],
            'ko' => ['title' => '이지보드', 'levelTxt' => '쉬운'],
            'zh' => ['title' => '简易板', 'levelTxt' => '容易的'],
            'de' => ['title' => 'Einfaches Brett', 'levelTxt' => 'Einfach'],
            'fr' => ['title' => 'Plateau facile', 'levelTxt' => 'Facile'],
            'es' => ['title' => 'Tablero fácil', 'levelTxt' => 'Fácil'],
            'ru' => ['title' => 'Лёгкая доска', 'levelTxt' => 'Лёгкий'],
            'pt' => ['title' => 'Tabuleiro fácil', 'levelTxt' => 'Fácil'],
        ],
    ],
    'board.ai.normal' => [
        'view' => 'boardAi',
        'level' => '3',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ bình thường', 'levelTxt' => 'Bình thường'],
            'en' => ['title' => 'Normal board', 'levelTxt' => 'Normal'],
            'ja' => ['title' => '通常ボード', 'levelTxt' => 'ツジョ'],
            'ko' => ['title' => '노멀 보드', 'levelTxt' => '노멀'],
            'zh' => ['title' => '普通板', 'levelTxt' => '典型的'],
            'de' => ['title' => 'Normales Brett', 'levelTxt' => 'Normalerweise'],
            'fr' => ['title' => 'Plateau normal', 'levelTxt' => 'Normalement'],
            'es' => ['title' => 'Tablero normal', 'levelTxt' => 'Normalmente'],
            'ru' => ['title' => 'Обычная доска', 'levelTxt' => 'Обычный'],
            'pt' => ['title' => 'Tabuleiro normal', 'levelTxt' => 'Normal'],
        ],
    ],
    'board.ai.hard' => [
        'view' => 'boardAi',
        'level' => '4',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ khó', 'levelTxt' => 'Khó'],
            'en' => ['title' => 'Hard board', 'levelTxt' => 'Hard'],
            'ja' => ['title' => 'ハードボード', 'levelTxt' => 'ハード'],
            'ko' => ['title' => '하드보드', 'levelTxt' => '하드'],
            'zh' => ['title' => '硬板', 'levelTxt' => '坚固的'],
            'de' => ['title' => 'Schweres Brett', 'levelTxt' => 'Schwer'],
            'fr' => ['title' => 'Plateau difficile', 'levelTxt' => 'Difficile'],
            'es' => ['title' => 'Tablero difícil', 'levelTxt' => 'Difícil'],
            'ru' => ['title' => 'Сложная доска', 'levelTxt' => 'Сложный'],
            'pt' => ['title' => 'Tabuleiro difícil', 'levelTxt' => 'Difícil'],
        ],
    ],
    'board.ai.hardest' => [
        'view' => 'boardAi',
        'level' => '5',
        'titles' => [
            'vi' => ['title' => 'Bàn cờ khó nhất', 'levelTxt' => 'Khó nhất'],
            'en' => ['title' => 'Hardest board', 'levelTxt' => 'Hardest'],
            'ja' => ['title' => '最も難しいボード', 'levelTxt' => '最も難しい'],
            'ko' => ['title' => '가장 단단한 보드', 'levelTxt' => '가장 단단한'],
            'zh' => ['title' => '最难的', 'levelTxt' => '最难的'],
            'de' => ['title' => 'Schwerstes Brett', 'levelTxt' => 'Am schwersten'],
            'fr' => ['title' => 'Plateau le plus difficile', 'levelTxt' => 'Le plus difficile'],
            'es' => ['title' => 'Tablero más difícil', 'levelTxt' => 'Más difícil'],
            'ru' => ['title' => 'Самая сложная доска', 'levelTxt' => 'Самый сложный'],
            'pt' => ['title' => 'Tabuleiro mais difícil', 'levelTxt' => 'Mais difícil'],
        ],
    ],
    'puzzle.ai.solve' => [
        'view' => 'puzzleAi',
        'level' => '6',
        'titles' => [
            'vi' => ['title' => 'Giải thế cờ', 'levelTxt' => 'Khó nhất'],
            'en' => ['title' => 'Solve puzzle', 'levelTxt' => 'Hardest'],
            'ja' => ['title' => 'パズルを解く', 'levelTxt' => '最も難しい'],
            'ko' => ['title' => '퍼즐을 풀다', 'levelTxt' => '가장 단단한'],
            'zh' => ['title' => '解决难题', 'levelTxt' => '最难的'],
            'de' => ['title' => 'Rätsel lösen', 'levelTxt' => 'Am schwersten'],
            'fr' => ['title' => 'Résoudre le problème', 'levelTxt' => 'Le plus difficile'],
            'es' => ['title' => 'Resolver el problema', 'levelTxt' => 'Más difícil'],
            'ru' => ['title' => 'Решить задачу', 'levelTxt' => 'Самый сложный'],
            'pt' => ['title' => 'Resolver problema', 'levelTxt' => 'Mais difícil'],
        ],
    ]
];

foreach ($localizedBoardPages as $pageKey => $pageData) {
    foreach (config('locales.supported', []) as $locale) {
        $localeData = $pickLocale($pageData['titles'], $locale);

        Route::match(['get', 'post'], localized_path($pageKey, ['fen' => '{fen}'], $locale), function ($fen) use ($pageKey, $pageData, $locale, $localeData) {

            // 1. Setup base view data
            $viewData = [
                'bodyClass' => ($pageData['view'] === 'puzzleAi') ? 'puzzle' : 'home',
                'fen' => $fen,
                'randomRoom' => app(GetRandomRoomAction::class)->execute(),
                'roomCode' => '',
                'cdnUrl' => url(''),
            ];

            // 2. Parse differences between standard board and AI boards
            if ($pageData['view'] === 'board') {
                $viewData['headTitle'] = $localeData;
            } else {
                $baseTitle = $localeData['title'];

                // Inject dynamic puzzle name specifically for puzzleAi
                if ($pageData['view'] === 'puzzleAi') {
                    $puzzleName = app(GetPuzzleQueriesAction::class)->getNameByFen($fen);
                    $viewData['headTitle'] = $puzzleName ? $baseTitle . ' "' . $puzzleName . '"' : $baseTitle;
                } else {
                    $viewData['headTitle'] = $baseTitle;
                }

                $viewData['level'] = $pageData['level'];
                $viewData['levelTxt'] = $localeData['levelTxt'];
            }

            return view($pageData['view'], localized_page_data($pageKey, $locale, $viewData, ['fen' => $fen]));
        })->where(['fen' => $fenRegex])->middleware("locale:{$locale}");
    }
}

$localizedLevelPages = [
    'ai.home' => [
        'vi' => ['title' => 'Trang chủ', 'level' => '3', 'levelTxt' => 'Bình thường'],
        'en' => ['title' => 'Home', 'level' => '3', 'levelTxt' => 'Normal'],
        'ja' => ['title' => 'ホームページ', 'level' => '3', 'levelTxt' => 'ツジョ'],
        'ko' => ['title' => '홈페이지', 'level' => '3', 'levelTxt' => '노멀'],
        'zh' => ['title' => '主页', 'level' => '3', 'levelTxt' => '典型的'],
        'de' => ['title' => 'Startseite', 'level' => '3', 'levelTxt' => 'Normalerweise'],
        'fr' => ['title' => 'Accueil', 'level' => '3', 'levelTxt' => 'Normalement'],
        'es' => ['title' => 'Inicio', 'level' => '3', 'levelTxt' => 'Normalmente'],
        'ru' => ['title' => 'Главная', 'level' => '3', 'levelTxt' => 'Обычный'],
        'pt' => ['title' => 'Início', 'level' => '3', 'levelTxt' => 'Normal'],
    ],
    'ai.easiest' => [
        'vi' => ['title' => 'Dễ nhất', 'level' => '1', 'levelTxt' => 'Dễ nhất'],
        'en' => ['title' => 'Easiest', 'level' => '1', 'levelTxt' => 'Easiest'],
        'ja' => ['title' => '最も簡単', 'level' => '1', 'levelTxt' => '最も簡単'],
        'ko' => ['title' => '가장 쉬운', 'level' => '1', 'levelTxt' => '가장 쉬운'],
        'zh' => ['title' => '最容易的', 'level' => '1', 'levelTxt' => '最容易的'],
        'de' => ['title' => 'Am einfachsten', 'level' => '1', 'levelTxt' => 'Am einfachsten'],
        'fr' => ['title' => 'Le plus facile', 'level' => '1', 'levelTxt' => 'Le plus facile'],
        'es' => ['title' => 'Más fácil', 'level' => '1', 'levelTxt' => 'Más fácil'],
        'ru' => ['title' => 'Самый лёгкий', 'level' => '1', 'levelTxt' => 'Самый лёгкий'],
        'pt' => ['title' => 'Mais fácil', 'level' => '1', 'levelTxt' => 'Mais fácil'],
    ],
    'ai.newbie' => [
        'vi' => ['title' => 'Mới chơi', 'level' => '1', 'levelTxt' => 'Mới chơi'],
        'en' => ['title' => 'Newbie', 'level' => '1', 'levelTxt' => 'Newbie'],
        'ja' => ['title' => '初心者', 'level' => '1', 'levelTxt' => '初心者'],
        'ko' => ['title' => '뉴비', 'level' => '1', 'levelTxt' => '뉴비'],
        'zh' => ['title' => '新手', 'level' => '1', 'levelTxt' => '新手'],
        'de' => ['title' => 'Anfänger', 'level' => '1', 'levelTxt' => 'Anfänger'],
        'fr' => ['title' => 'Débutant', 'level' => '1', 'levelTxt' => 'Débutant'],
        'es' => ['title' => 'Novato', 'level' => '1', 'levelTxt' => 'Novato'],
        'ru' => ['title' => 'Новичок', 'level' => '1', 'levelTxt' => 'Новичок'],
        'pt' => ['title' => 'Iniciante', 'level' => '1', 'levelTxt' => 'Iniciante'],
    ],
    'ai.easy' => [
        'vi' => ['title' => 'Dễ dàng', 'level' => '2', 'levelTxt' => 'Dễ dàng'],
        'en' => ['title' => 'Easy', 'level' => '2', 'levelTxt' => 'Easy'],
        'ja' => ['title' => '簡単', 'level' => '2', 'levelTxt' => '簡単'],
        'ko' => ['title' => '쉬운', 'level' => '2', 'levelTxt' => '쉬운'],
        'zh' => ['title' => '容易的', 'level' => '2', 'levelTxt' => '容易的'],
        'de' => ['title' => 'Einfach', 'level' => '2', 'levelTxt' => 'Einfach'],
        'fr' => ['title' => 'Facile', 'level' => '2', 'levelTxt' => 'Facile'],
        'es' => ['title' => 'Fácil', 'level' => '2', 'levelTxt' => 'Fácil'],
        'ru' => ['title' => 'Лёгкий', 'level' => '2', 'levelTxt' => 'Лёгкий'],
        'pt' => ['title' => 'Fácil', 'level' => '2', 'levelTxt' => 'Fácil'],
    ],
    'ai.normal' => [
        'vi' => ['title' => 'Bình thường', 'level' => '3', 'levelTxt' => 'Bình thường'],
        'en' => ['title' => 'Normal', 'level' => '3', 'levelTxt' => 'Normal'],
        'ja' => ['title' => 'ツジョ', 'level' => '3', 'levelTxt' => 'ツジョ'],
        'ko' => ['title' => '노멀', 'level' => '3', 'levelTxt' => '노멀'],
        'zh' => ['title' => '典型的', 'level' => '3', 'levelTxt' => '典型的'],
        'de' => ['title' => 'Normalerweise', 'level' => '3', 'levelTxt' => 'Normalerweise'],
        'fr' => ['title' => 'Normalement', 'level' => '3', 'levelTxt' => 'Normalement'],
        'es' => ['title' => 'Normalmente', 'level' => '3', 'levelTxt' => 'Normalmente'],
        'ru' => ['title' => 'Обычный', 'level' => '3', 'levelTxt' => 'Обычный'],
        'pt' => ['title' => 'Normal', 'level' => '3', 'levelTxt' => 'Normal'],
    ],
    'ai.hard' => [
        'vi' => ['title' => 'Khó', 'level' => '4', 'levelTxt' => 'Khó'],
        'en' => ['title' => 'Hard', 'level' => '4', 'levelTxt' => 'Hard'],
        'ja' => ['title' => 'ハード', 'level' => '4', 'levelTxt' => 'ハード'],
        'ko' => ['title' => '하드', 'level' => '4', 'levelTxt' => '하드'],
        'zh' => ['title' => '坚固的', 'level' => '4', 'levelTxt' => '坚固的'],
        'de' => ['title' => 'Schwer', 'level' => '4', 'levelTxt' => 'Schwer'],
        'fr' => ['title' => 'Difficile', 'level' => '4', 'levelTxt' => 'Difficile'],
        'es' => ['title' => 'Difícil', 'level' => '4', 'levelTxt' => 'Difícil'],
        'ru' => ['title' => 'Сложный', 'level' => '4', 'levelTxt' => 'Сложный'],
        'pt' => ['title' => 'Difícil', 'level' => '4', 'levelTxt' => 'Difícil'],
    ],
    'ai.hardest' => [
        'vi' => ['title' => 'Khó nhất', 'level' => '5', 'levelTxt' => 'Khó nhất'],
        'en' => ['title' => 'Hardest', 'level' => '5', 'levelTxt' => 'Hardest'],
        'ja' => ['title' => '最も難しい', 'level' => '5', 'levelTxt' => '最も難しい'],
        'ko' => ['title' => '가장 단단한', 'level' => '5', 'levelTxt' => '가장 단단한'],
        'zh' => ['title' => '最难的', 'level' => '5', 'levelTxt' => '最难的'],
        'de' => ['title' => 'Am schwersten', 'level' => '5', 'levelTxt' => 'Am schwersten'],
        'fr' => ['title' => 'Le plus difficile', 'level' => '5', 'levelTxt' => 'Le plus difficile'],
        'es' => ['title' => 'Más difícil', 'level' => '5', 'levelTxt' => 'Más difícil'],
        'ru' => ['title' => 'Самый сложный', 'level' => '5', 'levelTxt' => 'Самый сложный'],
        'pt' => ['title' => 'Mais difícil', 'level' => '5', 'levelTxt' => 'Mais difícil'],
    ],
    'ai.master' => [
        'vi' => ['title' => 'Kiện tướng', 'level' => '8', 'levelTxt' => 'Kiện tướng'],
        'en' => ['title' => 'Grandmaster', 'level' => '8', 'levelTxt' => 'Grandmaster'],
        'ja' => ['title' => 'マスター', 'level' => '8', 'levelTxt' => 'マスター'],
        'ko' => ['title' => '마스터', 'level' => '8', 'levelTxt' => '마스터'],
        'zh' => ['title' => '大师级', 'level' => '8', 'levelTxt' => '大师级'],
        'de' => ['title' => 'Meister', 'level' => '8', 'levelTxt' => 'Meister'],
        'fr' => ['title' => 'Maître', 'level' => '8', 'levelTxt' => 'Maître'],
        'es' => ['title' => 'Maestro', 'level' => '8', 'levelTxt' => 'Maestro'],
        'ru' => ['title' => 'Мастер', 'level' => '8', 'levelTxt' => 'Мастер'],
        'pt' => ['title' => 'Mestre', 'level' => '8', 'levelTxt' => 'Mestre'],
    ],
];

foreach ($localizedLevelPages as $pageKey => $localizedPages) {
    foreach (config('locales.supported', []) as $locale) {
        $page = $pickLocale($localizedPages, $locale);

        Route::match(['get', 'post'], localized_path($pageKey, [], $locale), function () use ($pageKey, $locale, $page) {

            // 1. Generate the view response
            $response = response()->view('ai', localized_page_data($pageKey, $locale, [
                // Which page this is, for the comments panel
                'pageKey' => $pageKey,
                'headTitle' => $page['title'],
                'bodyClass' => 'home',
                'randomRoom' => app(GetRandomRoomAction::class)->execute(),
                'roomCode' => '',
                'cdnUrl' => url(''),
                'level' => $page['level'],
                'levelTxt' => $page['levelTxt'],
            ]));

            return $response;

        })->middleware("locale:{$locale}");
    }
}

Route::match(['get', 'post'], '/play-with-ai', function () {
    return redirect('/en', 301);
});
Route::match(['get', 'post'], '/play-with-ai/easiest', function () {
    return redirect('/easiest', 301);
});
Route::match(['get', 'post'], '/play-with-ai/newbie', function () {
    return redirect('/newbie', 301);
});
Route::match(['get', 'post'], '/play-with-ai/easy', function () {
    return redirect('/easy', 301);
});
Route::match(['get', 'post'], '/play-with-ai/normal', function () {
    return redirect('/normal', 301);
});
Route::match(['get', 'post'], '/play-with-ai/hard', function () {
    return redirect('/hard', 301);
});
Route::match(['get', 'post'], '/play-with-ai/hardest', function () {
    return redirect('/hardest', 301);
});

// 301 redirects from retired level and board-level paths (config/locales.php 'redirects').
foreach (config('locales.redirects', []) as $type => $redirects) {
    foreach ($redirects as $old => $new) {
        $route = Route::match(['get', 'post'], $type === 'board' ? $old . '/{fen}' : $old, function (Request $request) use ($old, $new) {
            // Swap only the first segment so the encoded FEN and the query string survive.
            $target = '/' . $new . substr($request->getPathInfo(), strlen('/' . $old));
            $query = $request->getQueryString();

            return redirect($query ? $target . '?' . $query : $target, 301);
        });

        if ($type === 'board') {
            $route->where(['fen' => $fenRegex]);
        }
    }
}

$localizedStaticPages = [
    'about' => [
        'vi' => ['view' => 'about', 'title' => 'Giới thiệu'],
        'en' => ['view' => 'about', 'title' => 'About us'],
        'ja' => ['view' => 'about', 'title' => '約'],
        'ko' => ['view' => 'about', 'title' => '우리에 대해'],
        'zh' => ['view' => 'about', 'title' => '关于我们'],
        'de' => ['view' => 'about', 'title' => 'Über uns'],
        'fr' => ['view' => 'about', 'title' => 'À propos'],
        'es' => ['view' => 'about', 'title' => 'Sobre nosotros'],
        'ru' => ['view' => 'about', 'title' => 'О нас'],
        'pt' => ['view' => 'about', 'title' => 'Sobre nós'],
    ],
    'contact' => [
        'vi' => ['view' => 'contact', 'title' => 'Liên hệ'],
        'en' => ['view' => 'contact', 'title' => 'Contact us'],
        'ja' => ['view' => 'contact', 'title' => 'コンタクト'],
        'ko' => ['view' => 'contact', 'title' => '문의하기'],
        'zh' => ['view' => 'contact', 'title' => '联系我们'],
        'de' => ['view' => 'contact', 'title' => 'Kontakt'],
        'fr' => ['view' => 'contact', 'title' => 'Contactez-nous'],
        'es' => ['view' => 'contact', 'title' => 'Contacto'],
        'ru' => ['view' => 'contact', 'title' => 'Контакты'],
        'pt' => ['view' => 'contact', 'title' => 'Fale conosco'],
    ],
    'terms' => [
        'vi' => ['view' => 'terms', 'title' => 'Điều khoản và Điều kiện'],
        'en' => ['view' => 'terms', 'title' => 'Terms and Conditions'],
        'ja' => ['view' => 'terms', 'title' => '利用規約'],
        'ko' => ['view' => 'terms', 'title' => '이용약관'],
        'zh' => ['view' => 'terms', 'title' => '条款和条件'],
        'de' => ['view' => 'terms', 'title' => 'Allgemeine Geschäftsbedingungen'],
        'fr' => ['view' => 'terms', 'title' => 'Conditions générales'],
        'es' => ['view' => 'terms', 'title' => 'Términos y condiciones'],
        'ru' => ['view' => 'terms', 'title' => 'Условия использования'],
        'pt' => ['view' => 'terms', 'title' => 'Termos e Condições'],
    ],
    'privacy' => [
        'vi' => ['view' => 'privacy', 'title' => 'Chính sách bảo mật'],
        'en' => ['view' => 'privacy', 'title' => 'Privacy Policy'],
        'ja' => ['view' => 'privacy', 'title' => 'プライバシーポリシー'],
        'ko' => ['view' => 'privacy', 'title' => '개인정보 처리방침'],
        'zh' => ['view' => 'privacy', 'title' => '隐私政策'],
        'de' => ['view' => 'privacy', 'title' => 'Datenschutzerklärung'],
        'fr' => ['view' => 'privacy', 'title' => 'Politique de confidentialité'],
        'es' => ['view' => 'privacy', 'title' => 'Política de privacidad'],
        'ru' => ['view' => 'privacy', 'title' => 'Политика конфиденциальности'],
        'pt' => ['view' => 'privacy', 'title' => 'Política de Privacidade'],
    ],
];

foreach ($localizedStaticPages as $pageKey => $localizedPages) {
    foreach (config('locales.supported', []) as $locale) {
        $page = $pickLocale($localizedPages, $locale);

        Route::match(['get', 'post'], localized_path($pageKey, [], $locale), function () use ($pageKey, $locale, $page) {
            return view($page['view'], localized_page_data($pageKey, $locale, [
                'headTitle' => $page['title'],
                'bodyClass' => $pageKey,
                'randomRoom' => app(GetRandomRoomAction::class)->execute(),
                'roomCode' => '',
                'cdnUrl' => url(''),
            ]));
        })->middleware("locale:{$locale}");
    }
}

$localizedPuzzleListPages = [
    'vi' => ['view' => 'puzzleList', 'title' => 'Tất cả thế cờ'],
    'en' => ['view' => 'puzzleList', 'title' => 'All puzzles'],
    'ja' => ['view' => 'puzzleList', 'title' => 'すべてのパズル'],
    'ko' => ['view' => 'puzzleList', 'title' => '모든 퍼즐'],
    'zh' => ['view' => 'puzzleList', 'title' => '所有谜题'],
    'de' => ['view' => 'puzzleList', 'title' => 'Alle Rätsel'],
    'fr' => ['view' => 'puzzleList', 'title' => 'Tous les problèmes'],
    'es' => ['view' => 'puzzleList', 'title' => 'Todos los problemas'],
    'ru' => ['view' => 'puzzleList', 'title' => 'Все задачи'],
    'pt' => ['view' => 'puzzleList', 'title' => 'Todos os problemas'],
];

foreach (config('locales.supported', []) as $locale) {
    $page = $pickLocale($localizedPuzzleListPages, $locale);

    Route::match(['get', 'post'], localized_path('puzzle.list', [], $locale), function () use ($locale, $page) {
        $data = [
            'headTitle' => $page['title'],
            'bodyClass' => 'puzzle dashboard',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''),
        ];

        return view($page['view'], localized_page_data('puzzle.list', $locale, $data));
    })->middleware("locale:{$locale}");
}

$localizedUserListPages = [
    'vi' => ['view' => 'userList', 'title' => 'Tất cả kỳ thủ'],
    'en' => ['view' => 'userList', 'title' => 'All players'],
    'ja' => ['view' => 'userList', 'title' => 'すべてのプレイヤー'],
    'ko' => ['view' => 'userList', 'title' => '모든 플레이어'],
    'zh' => ['view' => 'userList', 'title' => '所有玩家'],
    'de' => ['view' => 'userList', 'title' => 'Alle Spieler'],
    'fr' => ['view' => 'userList', 'title' => 'Tous les joueurs'],
    'es' => ['view' => 'userList', 'title' => 'Todos los jugadores'],
    'ru' => ['view' => 'userList', 'title' => 'Все игроки'],
    'pt' => ['view' => 'userList', 'title' => 'Todos os jogadores'],
];

foreach (config('locales.supported', []) as $locale) {
    $page = $pickLocale($localizedUserListPages, $locale);

    Route::match(['get', 'post'], localized_path('user.list', [], $locale), function () use ($locale, $page) {
        $data = [
            'headTitle' => $page['title'],
            'bodyClass' => 'user dashboard',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode' => '',
            'cdnUrl' => url(''),
        ];

        return view($page['view'], localized_page_data('user.list', $locale, $data));
    })->middleware("locale:{$locale}");
}

$localizedRoomListPages = [
    'vi' => ['view' => 'roomList', 'title' => 'Sảnh chờ'],
    'en' => ['view' => 'roomList', 'title' => "Lobby"],
    'ja' => ['view' => 'roomList', 'title' => '部屋一覧'],
    'ko' => ['view' => 'roomList', 'title' => '방 목록'],
    'zh' => ['view' => 'roomList', 'title' => '房间列表'],
    'de' => ['view' => 'roomList', 'title' => 'Lobby'],
    'fr' => ['view' => 'roomList', 'title' => 'Salons'],
    'es' => ['view' => 'roomList', 'title' => 'Salas'],
    'ru' => ['view' => 'roomList', 'title' => 'Лобби'],
    'pt' => ['view' => 'roomList', 'title' => 'Lobby'],
];

foreach (config('locales.supported', []) as $locale) {
    $page = $pickLocale($localizedRoomListPages, $locale);

    Route::match(['get', 'post'], localized_path('room.list', [], $locale), function () use ($locale, $page) {
        $data = [
            'headTitle' => $page['title'],
            'bodyClass' => 'room dashboard',
            // The table is filled over AJAX by RoomController@getRoomsData (kept live by
            // Pusher + the server-reported timeout deadline), so the page itself no longer
            // loads every room row on each visit. `roomList` never read a $rooms variable.
            'roomCode' => '',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'cdnUrl' => url(''),
        ];

        return view($page['view'], localized_page_data('room.list', $locale, $data));
    })->middleware("locale:{$locale}");
}

// ==========================================
// COMMENTS PANEL (everyone reads, logged-in players write)
// ==========================================
// The third throttle argument keeps each limit in its own counter.
Route::prefix('comments-panel')
    ->name('comments-panel.')
    ->controller(\App\Http\Controllers\CommentsPanelController::class)
    ->group(function () {
        Route::get('/', 'index')->middleware('throttle:60,1,cp-read')->name('index');
        Route::get('login', 'login')->middleware('throttle:30,1,cp-login')->name('login');

        Route::middleware('auth')->group(function () {
            Route::post('/', 'store')->middleware('throttle:10,1,cp-write')->name('store');
            Route::post('{comment}/reaction', 'react')->middleware('throttle:60,1,cp-react')->whereNumber('comment')->name('react');
        });
    });
