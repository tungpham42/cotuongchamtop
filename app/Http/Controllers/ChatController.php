<?php

namespace App\Http\Controllers;

use App\Services\ChatLogService;
use Asika\Autolink\AutolinkStatic;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(private ChatLogService $chatLogs)
    {
    }

    /**
     * Consolidated chat message handler for every supported locale.
     *
     * Per-locale log folder, file suffix and session name come from
     * config('locales.chat') via ChatLogService.
     */
    public function postChat(Request $request)
    {
        $locale   = strtolower((string) $request->input('lang', app()->getLocale()));
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));
        $text     = (string) $request->input('text');

        if ($roomCode === null) {
            return response()->json(['status' => 'error', 'message' => 'Invalid room code'], 422);
        }

        session_name($this->chatLogs->sessionName($roomCode, $locale));
        session_start();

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
        $locale   = strtolower((string) $request->input('lang', app()->getLocale()));
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));
        $name     = trim((string) $request->input('name'));

        if ($roomCode === null || $name === '') {
            return response()->json(['status' => 'error', 'message' => 'Invalid input'], 422);
        }

        session_name($this->chatLogs->sessionName($roomCode, $locale));
        session_start();

        $_SESSION['name'] = stripslashes(htmlspecialchars($name));
        setcookie('cotuong_name', $_SESSION['name'], time() + (86400 * 30), '/');

        $msg = "<div class='msgln system-msg'><span class='chat-time'>".date('H:i')."</span> <span class='enter-info'>".__('Người dùng')." <b>{$_SESSION['name']}</b> ".__('đã vào phòng chat.')."</span></div>\n";
        $this->chatLogs->append($roomCode, $msg, $locale);

        return response()->json(['status' => 'success', 'name' => $_SESSION['name']]);
    }

    /**
     * Leave the chat (JSON). Replaces GET/POST ?logout=true on the room page.
     */
    public function leave(Request $request)
    {
        $locale   = strtolower((string) $request->input('lang', app()->getLocale()));
        $roomCode = $this->chatLogs->normalizeRoomCode($request->input('roomCode'));

        if ($roomCode === null) {
            return response()->json(['status' => 'error', 'message' => 'Invalid room code'], 422);
        }

        session_name($this->chatLogs->sessionName($roomCode, $locale));
        session_start();

        if (isset($_SESSION['name'])) {
            $msg = "<div class='msgln system-msg'><span class='chat-time'>".date('H:i')."</span> <span class='left-info'>".__('Người dùng')." <b>{$_SESSION['name']}</b> ".__('đã rời phòng chat.')."</span></div>\n";
            $this->chatLogs->append($roomCode, $msg, $locale);
            $_SESSION = [];
            setcookie('cotuong_name', '', time() - 3600, '/');
        }

        return response()->json(['status' => 'success']);
    }
}
