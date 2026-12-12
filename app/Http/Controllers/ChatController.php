<?php

namespace App\Http\Controllers;

use App\Services\ChatLogService;
use App\Services\LocalizedUrlService;
use Asika\Autolink\AutolinkStatic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class ChatController extends Controller
{
    public function __construct(
        private ChatLogService $chatLogs,
        private LocalizedUrlService $localizedUrls
    ) {
    }

    /**
     * Consolidated chat message handler for every supported locale.
     *
     * Per-locale log folder, file suffix and session key come from
     * config('locales.chat') via ChatLogService.
     */
    public function postChat(Request $request)
    {
        $locale   = $this->roomLocale($request);
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));
        $text     = (string) $request->input('text');

        if ($roomCode === null) {
            return response()->json(['status' => 'error', 'message' => 'Invalid room code'], 422);
        }

        $userName = $request->session()->get($this->sessionKey($roomCode, $locale));

        if ($userName !== null) {
            $text = AutolinkStatic::convertEmail(AutolinkStatic::convert(htmlspecialchars($text)));
            $time = date("Y-m-d | H:i:s");
            $userName = e($userName);
            $textMessage = "<div class='msgln'><span class='chat-time'>{$time}</span> <b class='user-name'>{$userName}</b> ".stripslashes($text)."<br></div>";

            $this->chatLogs->append($roomCode, $textMessage, $locale);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Join the chat (JSON). Replaces POSTing the whole room page.
     */
    public function enter(Request $request)
    {
        $locale   = $this->roomLocale($request);
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));
        $name     = trim((string) $request->input('name'));

        if ($roomCode === null || $name === '') {
            return response()->json(['status' => 'error', 'message' => 'Invalid input'], 422);
        }

        // Stored unescaped; escaped wherever it is written into HTML.
        $name = stripslashes($name);

        $request->session()->put($this->sessionKey($roomCode, $locale), $name);
        Cookie::queue('cotuong_name', $name, 60 * 24 * 30);

        $this->appendPresence($roomCode, $locale, $name, 'enter-info', 'đã vào phòng chat.');

        return response()->json(['status' => 'success', 'name' => $name]);
    }

    /**
     * Leave the chat (JSON). Replaces GET/POST ?logout=true on the room page.
     */
    public function leave(Request $request)
    {
        $locale   = $this->roomLocale($request);
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));

        if ($roomCode === null) {
            return response()->json(['status' => 'error', 'message' => 'Invalid room code'], 422);
        }

        // pull() reads the name and removes it, only for this room + locale.
        $name = $request->session()->pull($this->sessionKey($roomCode, $locale));

        if ($name !== null) {
            $this->appendPresence($roomCode, $locale, $name, 'left-info', 'đã rời phòng chat.');
            Cookie::queue(Cookie::forget('cotuong_name'));
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Locale of the room page that sent the request (its "lang" field).
     *
     * The request path (api/chat/...) carries no locale, so "lang" decides.
     * app()->getLocale() is only the fallback when it is missing or unsupported.
     */
    private function roomLocale(Request $request): string
    {
        $lang = $request->input('lang');
        $lang = is_string($lang) ? strtolower($lang) : '';

        return $this->localizedUrls->isSupported($lang) ? $lang : app()->getLocale();
    }

    /** Session key that holds the chat nickname for this room + locale. */
    private function sessionKey(string $roomCode, string $locale): string
    {
        return 'chat_names.' . $this->chatLogs->sessionName($roomCode, $locale);
    }

    /** Log a "joined" / "left" system line, translated into the room's locale. */
    private function appendPresence(string $roomCode, string $locale, string $name, string $class, string $action): void
    {
        $time = date('H:i');
        $user = __('Người dùng', [], $locale);
        $action = __($action, [], $locale);
        $name = e($name);

        $line = "<div class='msgln system-msg'><span class='chat-time'>{$time}</span> "
              . "<span class='{$class}'>{$user} <b>{$name}</b> {$action}</span></div>\n";

        $this->chatLogs->append($roomCode, $line, $locale);
    }
}
