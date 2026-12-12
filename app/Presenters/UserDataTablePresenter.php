<?php

namespace App\Presenters;

use App\Presenters\UserPresenter;

class UserDataTablePresenter
{
    protected string $locale;
    protected array $t;
    protected UserPresenter $userPresenter;

    public function __construct(string $locale, UserPresenter $userPresenter)
    {
        $this->locale = $locale;
        $this->userPresenter = $userPresenter;

        $texts = [
            'vi' => ['challenge' => 'Thách đấu', 'profile' => 'Hồ sơ'],
            'en' => ['challenge' => 'Challenge', 'profile' => 'Profile'],
            'es' => ['challenge' => 'Retar', 'profile' => 'Perfil'],
            'fr' => ['challenge' => 'Défier', 'profile' => 'Profil'],
            'de' => ['challenge' => 'Herausfordern', 'profile' => 'Profil'],
            'ru' => ['challenge' => 'Вызвать', 'profile' => 'Профиль'],
            'ja' => ['challenge' => '挑戦', 'profile' => 'プロフィール'],
            'ko' => ['challenge' => '도전', 'profile' => '프로필'],
            'zh' => ['challenge' => '挑战', 'profile' => '个人资料'],
            'pt' => ['challenge' => 'Desafiar', 'profile' => 'Perfil'],
        ];

        $this->t = $texts[$locale] ?? $texts['en'];
    }

    public function formatRank($row): string
    {
        $rank = (int) $this->userPresenter->renderUserRank($row->id);
        $tier = $rank >= 1 && $rank <= 3 ? ' xq-rank-' . $rank : '';
        $icon = $tier ? '<i class="fas fa-crown"></i> ' : '';
        return '<span class="xq-rank' . $tier . '">' . $icon . $rank . '</span>';
    }

    public function formatName($row): string
    {
        return $this->userPresenter->renderPlayerName($row->id, false, true);
    }

    public function formatElo($row): string
    {
        return '<span class="xq-pill"><i class="fas fa-bolt"></i> ' . $this->userPresenter->renderElo($row->id) . '</span>';
    }

    public function formatWinRate($row): string
    {
        $wins = (int) ($row->wins ?? 0);
        $total = (int) ($row->total_matches ?? 0);

        if ($total === 0) {
            return '<span class="text-muted">&mdash;</span>';
        }

        $rate = round($wins / $total * 100, 1);

        return '<div class="xq-win"><b>' . rtrim(rtrim(number_format($rate, 1, '.', ''), '0'), '.') . '%</b>'
            . '<small>(' . $wins . '/' . $total . ')</small>'
            . '<div class="xq-bar"><i style="width:' . min(100, max(0, $rate)) . '%"></i></div></div>';
    }

    public function formatTime($row): string
    {
        return date('Y-m-d | H:i:s', strtotime($row->created_at));
    }

    public function formatAction($row): string
    {
        if (auth()->check()) {
            if (auth()->id() != $row->id) {
                $actionBtn = '<a class="btn btn-danger text-light mr-1 pulse-red" style="width: fit-content;" href="javascript:compete('.$row->id.');"><i class="far fa-mouse"></i> '.$this->t['challenge'].'</a>';
            } else {
                $actionBtn = '<a class="btn btn-dark text-light mr-1" style="width: fit-content; cursor: not-allowed !important;" href="javascript:void(0);"><i class="far fa-ban"></i> '.$this->t['challenge'].'</a>';
            }
        } else {
            $actionBtn = '<a class="btn btn-danger text-light mr-1 pulse-red" style="width: fit-content;" href="'.localized_url('login').'"><i class="far fa-sign-in"></i> '.$this->t['challenge'].'</a>';
        }

        $actionBtn .= '<a class="btn btn-dark text-light" style="width: fit-content;" href="'.localized_url('app.player', ['id' => $row->id]).'"><i class="far fa-user-alt"></i> '.$this->t['profile'].'</a>';

        return $actionBtn;
    }
}
