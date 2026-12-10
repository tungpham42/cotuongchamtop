<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GameController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\XiangqiController;
use App\Http\Controllers\PuzzleController;
use App\Http\Controllers\Api\ChessAnalysisController;
use App\Http\Controllers\TitleController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CoupRoomController;

Route::middleware('auth:api')->get('/user', function (Request $request) {
    // Trả về đúng định dạng JSON mà Flarum dễ đọc nhất
    return response()->json([
        'id' => $request->user()->id,
        'name' => $request->user()->name,
        'email' => $request->user()->email,
    ]);
});

Route::middleware('web')->controller(ChessAnalysisController::class)->prefix('chess')->group(function () {
    Route::post('/analyze', 'analyze');
    Route::post('/chat', 'chat');
    Route::post('/coach', 'coach');
});

// Online Cờ úp. `web` middleware: these routes need the logged-in session (and CSRF) to know who moves.
Route::middleware('web')->controller(CoupRoomController::class)->prefix('coup')->group(function () {
    Route::post('/rooms', 'create');
    Route::get('/rooms/{code}/state', 'state')->middleware('throttle:120,1');
    Route::post('/rooms/{code}/move', 'move');
    Route::post('/rooms/{code}/resign', 'resign');
});

Route::middleware('web')->controller(XiangqiController::class)->prefix('xiangqi')->group(function () {
    Route::post('/best-move', 'getBestMove');
    Route::post('/hint', 'getHintMove');
    Route::post('/analyze', 'analyzePosition');
    Route::get('/status', 'getEngineStatus');
    Route::get('/health', 'healthCheck');
});

Route::post('/game/update-ratings', [GameController::class, 'updateRatings']);
Route::post('/fetchTitle', [TitleController::class, 'fetchTitle'])->name('fetchTitle');

Route::controller(RoomController::class)->group(function () {
    Route::post('/getNewRoom', 'getNewRoom')->name('getNewRoom');
    Route::post('/getLatestRoom', 'getLatestRoom')->name('getLatestRoom');
    Route::post('/createRoom', 'create')->name('create');
    Route::post('/compete', 'compete')->name('compete');
    Route::post('/joinRoom', 'join')->name('join');
    Route::post('/updateResult', 'updateResult')->name('updateResult');
    Route::post('/updateElo', 'updateElo')->name('updateElo');
    Route::post('/updateSideResult', 'updateSideResult')->name('updateSideResult');
    Route::post('/quickMatch', 'quickMatch')->name('quickMatch');
    Route::post('/getRoomIds', 'getRoomIds')->name('getRoomIds');
    Route::post('/getHostId', 'getHostId')->name('getHostId');
    Route::post('/hasRoomcode', 'hasRoomcode')->name('hasRoomcode');
    Route::get('/getPass/{code}', 'getPass')->name('getPass');
    Route::post('/changePass', 'changePass')->name('changePass');
    Route::post('/updateFEN', 'store')->name('store');
    Route::get('/readFEN/{code}', 'show')->name('show');
    Route::get('/readMoves/{code}', 'getMoves')->name('getMoves');
    Route::get('/getFEN/{code}', 'getEventStream')->name('getEventStream');
    Route::post('/startTimer/{roomCode}/{player}', 'startTimer');
    Route::post('/switchTurn/{roomCode}', 'switchTurn');
    Route::get('/getTime/{roomCode}', 'getTime');
    Route::post('/saveTime/{roomCode}', 'saveTime');
    Route::post('/startMatch/{roomCode}', 'startMatch')->name('startMatch');
    Route::post('/room/{code}/signal', 'sendSignal')->name('room.signal');
    Route::post('/room/{code}/rematch', 'rematch')->name('room.rematch');
});

Route::controller(UserController::class)->group(function () {
    Route::post('/renderPlayersTitle', 'renderPlayersTitle')->name('renderPlayersTitle');
    Route::post('/getName', 'getName')->name('getName');
    Route::post('/getNameEmail', 'getNameEmail')->name('getNameEmail');
    Route::post('/getPoints', 'getPoints')->name('getPoints');
    Route::post('/getWinMatchPoints', 'getWinMatchPoints')->name('getWinMatchPoints');
    Route::post('/getLoseMatchPoints', 'getLoseMatchPoints')->name('getLoseMatchPoints');
    Route::post('/getDrawMatchPoints', 'getDrawMatchPoints')->name('getDrawMatchPoints');
    Route::post('/getTotalMatchPoints', 'getTotalMatchPoints')->name('getTotalMatchPoints');
    Route::post('/updatePoints', 'updatePoints')->name('updatePoints');
});

Route::controller(MailController::class)->group(function () {
    Route::post('/contact-mail', 'sendContact')->name('mail.contact');
    Route::post('/competeMail', 'competeMail')->name('competeMail');
});

Route::controller(ChatController::class)->group(function () {
    Route::post('/chat/post', 'postChat')->name('chat.post');
    Route::post('/chat/enter', 'enter')->name('chat.enter');
    Route::post('/chat/leave', 'leave')->name('chat.leave');
});

Route::controller(PuzzleController::class)->group(function () {
    Route::post('/createPuzzle', 'create')->name('createPuzzle');
    Route::post('/checkUniqueName', 'checkUniqueName')->name('checkUniqueName');
    Route::post('/upvote', 'upvote')->name('upvote');
    Route::post('/downvote', 'downvote')->name('downvote');
    Route::post('/totalRating', 'totalRating')->name('totalRating');

    Route::prefix('puzzles')->group(function () {
        Route::post('/', 'create')->name('puzzles.create');
        Route::post('/check-name', 'checkUniqueName')->name('puzzles.check-name');
        Route::get('/{slug}/reactions', 'getReactions')->name('puzzles.reactions.show');
        Route::post('/{slug}/reactions', 'react')->name('puzzles.reactions.store');
        Route::get('/{slug}/comments', 'comments')->name('puzzles.comments.index');
        Route::post('/{slug}/comments', 'addComment')->name('puzzles.comments.store');
        Route::post('/{slug}/comments/{comment}/like', 'likeComment')->name('puzzles.comments.like');
    });
});
