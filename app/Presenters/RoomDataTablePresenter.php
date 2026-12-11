<?php

namespace App\Presenters;

use App\Http\Controllers\RoomController;

class RoomDataTablePresenter
{
    protected string $locale;
    protected array $t;

    public function __construct(string $locale)
    {
        $this->locale = $locale;

        // This array could eventually be moved to standard Laravel lang/ files
        $texts = [
            'vi' => ['public' => 'Công khai', 'private' => 'Riêng tư', 'red' => 'Đỏ', 'black' => 'Đen', 'guest_won' => 'Đen thắng', 'draw' => 'Hòa', 'host_won' => 'Đỏ thắng', 'not_started' => 'Chưa bắt đầu', 'ongoing' => 'Đang đấu', 'play' => 'Chơi', 'watch' => 'Theo dõi', 'finished_btn' => 'Đã xong', 'finished_auth' => 'Đã đấu xong', 'play_now' => 'Chơi nào', 'login' => 'Đăng nhập', 'preview' => 'Xem trước'],
            'en' => ['public' => 'Public', 'private' => 'Private', 'red' => 'Red', 'black' => 'Black', 'guest_won' => 'Guest won', 'draw' => 'Draw', 'host_won' => 'Host won', 'not_started' => 'Not started', 'ongoing' => 'Ongoing', 'play' => 'Play', 'watch' => 'Watch', 'finished_btn' => 'Finished', 'finished_auth' => 'Finished', 'play_now' => 'Play now', 'login' => 'Login', 'preview' => 'Preview'],
            'es' => ['public' => 'Pública', 'private' => 'Privada', 'red' => 'Rojas', 'black' => 'Negras', 'guest_won' => 'Ganó el invitado', 'draw' => 'Tablas', 'host_won' => 'Ganó el anfitrión', 'not_started' => 'Sin empezar', 'ongoing' => 'En curso', 'play' => 'Jugar', 'watch' => 'Observar', 'finished_btn' => 'Terminada', 'finished_auth' => 'Terminada', 'play_now' => 'Jugar ya', 'login' => 'Iniciar sesión', 'preview' => 'Vista previa'],
            'fr' => ['public' => 'Publique', 'private' => 'Privée', 'red' => 'Rouge', 'black' => 'Noir', 'guest_won' => 'L\'invité a gagné', 'draw' => 'Match nul', 'host_won' => 'L\'hôte a gagné', 'not_started' => 'Pas commencée', 'ongoing' => 'En cours', 'play' => 'Jouer', 'watch' => 'Regarder', 'finished_btn' => 'Terminée', 'finished_auth' => 'Terminée', 'play_now' => 'Jouer maintenant', 'login' => 'Connexion', 'preview' => 'Aperçu'],
            'de' => ['public' => 'Öffentlich', 'private' => 'Privat', 'red' => 'Rot', 'black' => 'Schwarz', 'guest_won' => 'Gast hat gewonnen', 'draw' => 'Remis', 'host_won' => 'Gastgeber hat gewonnen', 'not_started' => 'Nicht gestartet', 'ongoing' => 'Läuft gerade', 'play' => 'Spielen', 'watch' => 'Zuschauen', 'finished_btn' => 'Beendet', 'finished_auth' => 'Beendet', 'play_now' => 'Jetzt spielen', 'login' => 'Anmelden', 'preview' => 'Vorschau'],
            'ru' => ['public' => 'Публичная', 'private' => 'Приватная', 'red' => 'Красные', 'black' => 'Чёрные', 'guest_won' => 'Победил гость', 'draw' => 'Ничья', 'host_won' => 'Победил хозяин', 'not_started' => 'Не начата', 'ongoing' => 'Идёт игра', 'play' => 'Играть', 'watch' => 'Наблюдать', 'finished_btn' => 'Завершена', 'finished_auth' => 'Завершена', 'play_now' => 'Играть сейчас', 'login' => 'Войти', 'preview' => 'Предпросмотр'],
            'ja' => ['public' => '公開', 'private' => '非公開', 'red' => '赤', 'black' => '黒', 'guest_won' => 'ゲストの勝ち', 'draw' => '引き分け', 'host_won' => 'ホストの勝ち', 'not_started' => '未開始', 'ongoing' => '対局中', 'play' => '参加', 'watch' => '観戦', 'finished_btn' => '終了', 'finished_auth' => '終了', 'play_now' => '今すぐ参加', 'login' => 'ログイン', 'preview' => 'プレビュー'],
            'ko' => ['public' => '공개', 'private' => '비공개', 'red' => '홍', 'black' => '흑', 'guest_won' => '손님 승리', 'draw' => '무승부', 'host_won' => '방장 승리', 'not_started' => '시작 전', 'ongoing' => '진행 중', 'play' => '참여', 'watch' => '관전', 'finished_btn' => '종료', 'finished_auth' => '종료', 'play_now' => '지금 참여', 'login' => '로그인', 'preview' => '미리보기'],
            'zh' => ['public' => '公开', 'private' => '私密', 'red' => '红方', 'black' => '黑方', 'guest_won' => '客方获胜', 'draw' => '和棋', 'host_won' => '房主获胜', 'not_started' => '未开始', 'ongoing' => '进行中', 'play' => '参加', 'watch' => '观战', 'finished_btn' => '已结束', 'finished_auth' => '已结束', 'play_now' => '立即参加', 'login' => '登录', 'preview' => '预览'],
            'pt' => ['public' => 'Pública', 'private' => 'Privada', 'red' => 'Vermelhas', 'black' => 'Pretas', 'guest_won' => 'Convidado venceu', 'draw' => 'Empate', 'host_won' => 'Anfitrião venceu', 'not_started' => 'Não iniciada', 'ongoing' => 'Em andamento', 'play' => 'Jogar', 'watch' => 'Assistir', 'finished_btn' => 'Encerrada', 'finished_auth' => 'Encerrada', 'play_now' => 'Jogar agora', 'login' => 'Entrar', 'preview' => 'Pré-visualizar'],
        ];

        $this->t = $texts[$locale] ?? $texts['en'];
    }

    public function formatCode($row): string
    {
        $roomNameRaw = !empty($row->name) ? $row->name : $row->code;
        // Room names are typed by players and this column is rendered raw, so escape here.
        $roomNameHtml = '<span class="xq-room-name">' . e($roomNameRaw, false) . '</span>';

        // The medallion shows the general of the side to move, drawn with the current piece set.
        $side = str_contains($row->fen, ' b ') ? 'b' : 'r';
        $medal = '<span class="xq-medal xq-medal--' . $side . '" aria-hidden="true"></span>';

        // data-coup (face-down squares) lets the preview board turn those pieces over.
        $fenAttr = 'data-fen="'.$row->fen.'"';
        if ($row->is_hidden_pieces && $row->hidden_deal) {
            $fenAttr .= ' data-coup="'.implode(',', $row->hiddenGame()->hiddenSquares()).'"';
        }
        if ($row->is_hidden_pieces) {
            $roomNameHtml .= '<span class="xq-coup-tag"><i class="fas fa-question"></i></span>';
        }

        $iconClass = empty($row->pass) ? 'fa-globe' : 'fa-lock';
        $iconTooltip = empty($row->pass) ? $this->t['public'] : $this->t['private'];
        $iconHtml = '<i class="ml-2 far xq-state ' . $iconClass . ' text-warning" data-toggle="tooltip" data-placement="top" data-original-title="' . $iconTooltip . '"></i>';

        if (!isset($row->host_id)) {
            return '<a style="text-decoration: none !important;" class="disabled" '.$fenAttr.' data-code="'.$row->code.'" href="javascript:void(0)">' . $medal . $roomNameHtml . '</a>' . $iconHtml;
        }

        if (auth()->check()) {
            if (isset($row->result)) {
                $statusIcon = '<i class="ml-2 far xq-state fa-archive text-secondary" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['finished_auth'].'"></i>';
                return '<a class="showPromotion" href="javascript:void(0)" style="text-decoration: none !important;" '.$fenAttr.' data-code="'.$row->code.'">' . $medal . $roomNameHtml . '</a>' . $statusIcon;
            }

            $statusIcon = '<i class="ml-2 far xq-state fa-mouse text-warning pulse-gold" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['play_now'].'"></i>';
            return '<a href="javascript:joinMatch(`'.$row->code.'`)" style="text-decoration: none !important;" '.$fenAttr.' data-code="'.$row->code.'">' . $medal . $roomNameHtml . '</a>' . $statusIcon;
        }

        $statusIcon = '<i class="ml-2 far xq-state fa-sign-in text-warning" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['login'].'"></i>';
        return '<a style="text-decoration: none !important;" href="javascript:void(0)" '.$fenAttr.' data-code="'.$row->code.'">' . $medal . $roomNameHtml . '</a>' . $statusIcon;
    }

    public function formatTurn($row): string
    {
        if (str_contains($row->fen, ' r ')) {
            return $this->turnBadge('r', $this->t['red']);
        }
        if (str_contains($row->fen, ' b ')) {
            return $this->turnBadge('b', $this->t['black']);
        }
        return '';
    }

    private function turnBadge(string $side, string $label): string
    {
        return '<span class="badge badge-status xq-turn xq-turn--'.$side.'"><span class="xq-turn-piece" aria-hidden="true"></span>'.$label.'</span>';
    }

    public function formatResult($row): string
    {
        // 1. Determine the effective result, prioritizing timeouts
        $effectiveResult = $row->result ?? null;

        if (isset($row->red_time) && $row->red_time <= 0) {
            $effectiveResult = '-1'; // Red ran out of time, Guest (Black) wins
        } elseif (isset($row->black_time) && $row->black_time <= 0) {
            $effectiveResult = '1'; // Black ran out of time, Host (Red) wins
        }

        // 2. Render the appropriate badge based on the effective result
        if (isset($effectiveResult)) {
            switch ((string) $effectiveResult) {
                case '-1':
                    return '<span class="badge badge-status xq-res xq-res--black"><i class="fas fa-crown"></i> '.$this->t['guest_won'].'</span>';
                case '0':
                    return '<span class="badge badge-status xq-res xq-res--draw"><i class="fas fa-handshake"></i> '.$this->t['draw'].'</span>';
                case '1':
                    return '<span class="badge badge-status xq-res xq-res--red"><i class="fas fa-crown"></i> '.$this->t['host_won'].'</span>';
            }
        }

        // 3. Fallback logic for games without a definitive result
        if ($row->fen == RoomController::INITIAL_FEN) {
            return '<span class="badge badge-status xq-res xq-res--idle"><i class="fas fa-hourglass-start"></i> '.$this->t['not_started'].'</span>';
        }

        return '<span class="badge badge-status xq-res xq-res--live"><i class="fas fa-circle"></i> '.$this->t['ongoing'].'</span>';
    }

    public function formatAction($row): string
    {
        $urlRed   = localized_url('room.red', ['code' => $row->code], $this->locale);
        $urlBlack = localized_url('room.black', ['code' => $row->code], $this->locale);
        $urlWatch = localized_url('room.watch', ['code' => $row->code], $this->locale);
        $urlHost  = localized_url('room.host', ['code' => $row->code], $this->locale);
        $urlLogin = localized_url('login', [], $this->locale);

        $actionBtn = '';
        if (!isset($row->host_id)) {
            if ($row->fen == RoomController::INITIAL_FEN) {
                $btnHref = empty($row->pass) ? $urlRed : $urlHost;
                $actionBtn = '<a class="btn btn-danger xq-act xq-act--red pulse-red text-light mr-1 showPromotion" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$btnHref.'"><i class="far fa-mouse"></i> '.$this->t['play'].'</a>';

                if (empty($row->pass)) {
                    $actionBtn .= '<a class="btn btn-light text-warning watch-btn border-warning showPromotion" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlWatch.'" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['public'].'"><i class="far fa-globe"></i> '.$this->t['watch'].'</a>';
                } else {
                    $actionBtn .= '<a class="btn btn-warning text-light watch-btn border-warning showPromotion" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlWatch.'" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['private'].'"><i class="far fa-lock"></i> '.$this->t['watch'].'</a>';
                }
            } else {
                if (isset($row->result) && (str_contains($row->fen, ' b ') || str_contains($row->fen, ' r '))) {
                    $actionBtn = '<a class="btn btn-dark xq-act xq-act--done text-light mr-1" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="javascript:void(0);"><i class="far fa-ban"></i> '.$this->t['finished_btn'].'</a>';
                } else {
                    if (str_contains($row->fen, ' b ')) {
                        $actionBtn = '<a class="btn btn-dark xq-act xq-act--black text-light mr-1 showPromotion pulse-dark" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlBlack.'"><i class="far fa-mouse"></i> '.$this->t['play'].'</a>';
                    } else if (str_contains($row->fen, ' r ')) {
                        $actionBtn = '<a class="btn btn-danger xq-act xq-act--red text-light mr-1 showPromotion pulse-red" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlRed.'"><i class="far fa-mouse"></i> '.$this->t['play'].'</a>';
                    }
                }
                if (empty($row->pass)) {
                    $actionBtn .= '<a class="btn btn-light text-warning watch-btn border-warning showPromotion" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlWatch.'" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['public'].'"><i class="far fa-globe"></i> '.$this->t['watch'].'</a>';
                } else {
                    $actionBtn .= '<a class="btn btn-warning text-light watch-btn border-warning showPromotion" data-fen="'.$row->fen.'" data-code="'.$row->code.'" href="'.$urlWatch.'" data-toggle="tooltip" data-placement="top" data-original-title="'.$this->t['private'].'"><i class="far fa-lock"></i> '.$this->t['watch'].'</a>';
                }
            }
        } else {
            if (auth()->check()) {
                if (isset($row->result)) {
                    $actionBtn = '<a class="btn btn-dark xq-act xq-act--done text-light showPromotion" href="'.$urlWatch.'"><i class="far fa-archive"></i> '.$this->t['finished_auth'].'</a>';
                } else {
                    $actionBtn = '<a class="btn btn-danger xq-act xq-act--red text-light pulse-red" href="javascript:joinMatch(`'.$row->code.'`)"><i class="far fa-mouse"></i> '.$this->t['play_now'].'</a>';
                }
            } else {
                if (str_contains($row->fen, ' r ')) {
                    $actionBtn = '<a class="btn btn-danger xq-act xq-act--red text-light showPromotion pulse-red" href="'.$urlLogin.'"><i class="far fa-sign-in"></i> '.$this->t['login'].'</a>';
                } else if (str_contains($row->fen, ' b ')) {
                    $actionBtn = '<a class="btn btn-dark xq-act xq-act--black text-light showPromotion pulse-dark" href="'.$urlLogin.'"><i class="far fa-sign-in"></i> '.$this->t['login'].'</a>';
                } else {
                    $actionBtn = '<a class="btn btn-secondary xq-act xq-act--muted text-light showPromotion" href="'.$urlLogin.'"><i class="far fa-sign-in"></i> '.$this->t['login'].'</a>';
                }
            }
        }

        $actionBtn .= '<a class="ml-1 btn previewBtn xq-eye"><i class="far fa-eye"></i> '.$this->t['preview'].'</a>';
        return $actionBtn;
    }

    public function formatTime($row): string
    {
        $at = strtotime($row->modified_at);
        return '<span class="xq-time"><b>'.date('H:i:s', $at).'</b><small>'.date('Y-m-d', $at).'</small></span>';
    }
}
