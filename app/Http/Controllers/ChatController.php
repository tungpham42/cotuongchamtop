<?php

namespace App\Http\Controllers;

use App\Services\ChatLogService;
use App\Services\LocalizedUrlService;
use Asika\Autolink\AutolinkStatic;
use Illuminate\Http\Request;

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
     * Per-locale log folder, file suffix and session name come from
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

        $this->startChatSession($roomCode, $locale);

        if (isset($_SESSION['name'])) {
            $text = AutolinkStatic::convertEmail(AutolinkStatic::convert(htmlspecialchars($text)));
            $time = date("Y-m-d | H:i:s");
            $userName = $_SESSION['name'];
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

        $this->startChatSession($roomCode, $locale);

        $_SESSION['name'] = stripslashes(htmlspecialchars($name));
        setcookie('cotuong_name', $_SESSION['name'], time() + (86400 * 30), '/');

        $this->appendPresence($roomCode, $locale, 'enter-info', 'đã vào phòng chat.');

        return response()->json(['status' => 'success', 'name' => $_SESSION['name']]);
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

        $this->startChatSession($roomCode, $locale);

        if (isset($_SESSION['name'])) {
            $this->appendPresence($roomCode, $locale, 'left-info', 'đã rời phòng chat.');
            $_SESSION = [];
            setcookie('cotuong_name', '', time() - 3600, '/');
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Locale of the room page that sent the request (its "lang" field).
     *
     * API routes do not run SetLocale, so app()->getLocale() here is only the
     * configured default, used when "lang" is missing or unsupported.
     */
    private function roomLocale(Request $request): string
    {
        $lang = $request->input('lang');
        $lang = is_string($lang) ? strtolower($lang) : '';

        return $this->localizedUrls->isSupported($lang) ? $lang : app()->getLocale();
    }

    private function startChatSession(string $roomCode, string $locale): void
    {
        session_name($this->chatLogs->sessionName($roomCode, $locale));
        session_start();
    }

    /** Log a "joined" / "left" system line, translated into the room's locale. */
    private function appendPresence(string $roomCode, string $locale, string $class, string $action): void
    {
        $time = date('H:i');
        $user = __('Người dùng', [], $locale);
        $action = __($action, [], $locale);

        $line = "<div class='msgln system-msg'><span class='chat-time'>{$time}</span> "
              . "<span class='{$class}'>{$user} <b>{$_SESSION['name']}</b> {$action}</span></div>\n";

        $this->chatLogs->append($roomCode, $line, $locale);
    }
}
