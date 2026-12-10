<?php

namespace App\Support;

/**
 * Server side of Cờ úp (Jieqi) for online rooms. Mirrors the rules of public/js/coup.js.
 *
 * The shuffled identities (the "deal") never leave the server. A game is the deal plus the
 * list of moves ("b2e2"); clients only get state(), where a face-down piece carries the role
 * of its starting square and nothing about what it really is.
 *
 * Squares are indices rank * 9 + file, rank 0 being Red's back rank. Pieces are
 * ['color' => 'r'|'b', 'type' => k|a|b|n|r|c|p, 'hidden' => bool].
 */
class HiddenXiangqi
{
    private const START = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR';
    private const POOL = ['r', 'r', 'n', 'n', 'b', 'b', 'a', 'a', 'c', 'c', 'p', 'p', 'p', 'p', 'p'];
    private const DRAW_HALF_MOVES = 120;
    private const FILES = 'abcdefghi';
    private const ORTHO = [[1, 0], [-1, 0], [0, 1], [0, -1]];
    private const DIAG = [[1, 1], [1, -1], [-1, 1], [-1, -1]];
    // [file step, rank step, leg file, leg rank]
    private const KNIGHT = [
        [1, 2, 0, 1], [-1, 2, 0, 1], [1, -2, 0, -1], [-1, -2, 0, -1],
        [2, 1, 1, 0], [2, -1, 1, 0], [-2, 1, -1, 0], [-2, -1, -1, 0],
    ];

    private array $board;
    private string $turn = 'r';
    private int $half = 0;
    private int $full = 1;
    private array $captured = ['r' => [], 'b' => []];
    private array $history = [];

    /** A fresh shuffle: the 15 hidden identities of each side, in starting-square order. */
    public static function deal(): array
    {
        $shuffle = function (array $pool): array {
            for ($i = count($pool) - 1; $i > 0; $i--) {
                $j = random_int(0, $i);
                [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
            }
            return $pool;
        };

        return ['r' => $shuffle(self::POOL), 'b' => $shuffle(self::POOL)];
    }

    /** Position after playing $moves from the deal. */
    public static function replay(array $deal, array $moves = []): self
    {
        $game = new self($deal);
        foreach ($moves as $move) {
            $game->apply((string) $move);
        }
        return $game;
    }

    private function __construct(array $deal)
    {
        $this->board = array_fill(0, 90, null);
        $next = ['r' => 0, 'b' => 0];

        foreach (self::slots() as $i => $role) {
            $color = intdiv($i, 9) <= 4 ? 'r' : 'b';
            $this->board[$i] = $role === 'k'
                ? ['color' => $color, 'type' => 'k', 'hidden' => false]
                : ['color' => $color, 'type' => $deal[$color][$next[$color]++], 'hidden' => true];
        }
    }

    /** Starting square index => piece letter, e.g. b2 => 'c'. */
    private static function slots(): array
    {
        static $slots = null;
        if ($slots === null) {
            $slots = [];
            foreach (explode('/', self::START) as $n => $row) {
                $rank = 9 - $n;
                $file = 0;
                foreach (str_split($row) as $ch) {
                    if (ctype_digit($ch)) {
                        $file += (int) $ch;
                        continue;
                    }
                    $slots[$rank * 9 + $file] = strtolower($ch);
                    $file++;
                }
            }
            ksort($slots);
        }
        return $slots;
    }

    public function turn(): string
    {
        return $this->turn;
    }

    /** Number of moves played. */
    public function ply(): int
    {
        return count($this->history);
    }

    /** No legal move for the side to move, or the no-progress draw. */
    public function isOver(): bool
    {
        return $this->half >= self::DRAW_HALF_MOVES || !$this->legalMoves();
    }

    /** Play "b2e2". Returns false (and changes nothing) when the move is not legal. */
    public function apply(string $move): bool
    {
        if (!preg_match('/^([a-i])([0-9])([a-i])([0-9])$/', $move, $m)) {
            return false;
        }
        $from = (int) $m[2] * 9 + strpos(self::FILES, $m[1]);
        $to = (int) $m[4] * 9 + strpos(self::FILES, $m[3]);

        if ($this->half >= self::DRAW_HALF_MOVES || !in_array([$from, $to], $this->legalMoves(), true)) {
            return false;
        }

        $piece = $this->board[$from];
        $target = $this->board[$to];
        $record = [
            'color'          => $piece['color'],
            'from'           => $m[1] . $m[2],
            'to'             => $m[3] . $m[4],
            'piece'          => $piece['type'],
            'hidden'         => $piece['hidden'],
            'captured'       => $target['type'] ?? null,
            'capturedHidden' => $target['hidden'] ?? false,
            'flags'          => ($target ? 'c' : 'n') . ($piece['hidden'] ? 'u' : ''),
        ];

        if ($target) {
            $this->captured[$target['color']][] = [
                'type' => $target['type'], 'wasHidden' => $target['hidden'], 'square' => $record['to'],
            ];
        }
        if ($piece['hidden']) {
            $piece['hidden'] = false;
            $record['revealed'] = $piece['type'];
        }
        $this->board[$to] = $piece;
        $this->board[$from] = null;

        $this->half = ($target || isset($record['revealed'])) ? 0 : $this->half + 1;
        if ($this->turn === 'b') {
            $this->full++;
        }
        $this->turn = $this->turn === 'r' ? 'b' : 'r';
        $record['check'] = $this->inCheck($this->turn);
        $this->history[] = $record;

        return true;
    }

    /** What the piece on index $i moves like. */
    private function role(int $i): string
    {
        return $this->board[$i]['hidden'] ? self::slots()[$i] : $this->board[$i]['type'];
    }

    /** Xiangqi FEN of the visible board (face-down pieces shown by their role). */
    public function fen(): string
    {
        $rows = [];
        for ($r = 9; $r >= 0; $r--) {
            $row = '';
            $empty = 0;
            for ($f = 0; $f < 9; $f++) {
                $i = $r * 9 + $f;
                if (!$this->board[$i]) {
                    $empty++;
                    continue;
                }
                $row .= ($empty ?: '') . $this->letter($i);
                $empty = 0;
            }
            $rows[] = $row . ($empty ?: '');
        }

        return implode('/', $rows) . " {$this->turn} - - {$this->half} {$this->full}";
    }

    private function letter(int $i): string
    {
        $role = $this->role($i);
        return $this->board[$i]['color'] === 'r' ? strtoupper($role) : $role;
    }

    /** Squares (names) still holding a face-down piece. */
    public function hiddenSquares(): array
    {
        $squares = [];
        foreach ($this->board as $i => $p) {
            if ($p && $p['hidden']) {
                $squares[] = self::FILES[$i % 9] . intdiv($i, 9);
            }
        }
        return $squares;
    }

    /** Public state, in the shape CoUp.load() of public/js/coup.js expects. */
    public function state(): array
    {
        $board = [];
        foreach ($this->board as $i => $p) {
            $board[] = !$p ? '' : $this->letter($i) . ($p['hidden'] ? '?' : '');
        }

        return [
            'board'    => $board,
            'turn'     => $this->turn,
            'half'     => $this->half,
            'full'     => $this->full,
            'captured' => $this->captured,
            'history'  => $this->history,
            'ply'      => $this->ply(),
        ];
    }

    // ---- move generation ----

    private function pseudoMoves(int $from): array
    {
        $piece = $this->board[$from];
        $color = $piece['color'];
        $f0 = $from % 9;
        $r0 = intdiv($from, 9);
        $out = [];

        $onBoard = fn (int $f, int $r): bool => $f >= 0 && $f < 9 && $r >= 0 && $r < 10;
        $inPalace = fn (int $f, int $r): bool => $f >= 3 && $f <= 5 && ($color === 'r' ? $r <= 2 : $r >= 7);
        $crossed = fn (int $r): bool => $color === 'r' ? $r >= 5 : $r <= 4;
        $add = function (int $f, int $r) use (&$out, $color): void {
            $to = $r * 9 + $f;
            if (!$this->board[$to] || $this->board[$to]['color'] !== $color) {
                $out[] = $to;
            }
        };

        switch ($this->role($from)) {
            case 'k':
                foreach (self::ORTHO as [$df, $dr]) {
                    if ($onBoard($f0 + $df, $r0 + $dr) && $inPalace($f0 + $df, $r0 + $dr)) {
                        $add($f0 + $df, $r0 + $dr);
                    }
                }
                break;
            case 'a':
                foreach (self::DIAG as [$df, $dr]) {
                    $f = $f0 + $df;
                    $r = $r0 + $dr;
                    if ($onBoard($f, $r) && (!$piece['hidden'] || $inPalace($f, $r))) {
                        $add($f, $r);
                    }
                }
                break;
            case 'b':
                foreach (self::DIAG as [$df, $dr]) {
                    $f = $f0 + 2 * $df;
                    $r = $r0 + 2 * $dr;
                    if (!$onBoard($f, $r) || ($piece['hidden'] && $crossed($r))) {
                        continue;
                    }
                    if (!$this->board[($r0 + $dr) * 9 + $f0 + $df]) {
                        $add($f, $r);
                    }
                }
                break;
            case 'n':
                foreach (self::KNIGHT as [$df, $dr, $lf, $lr]) {
                    $f = $f0 + $df;
                    $r = $r0 + $dr;
                    if ($onBoard($f, $r) && !$this->board[($r0 + $lr) * 9 + $f0 + $lf]) {
                        $add($f, $r);
                    }
                }
                break;
            case 'r':
                foreach (self::ORTHO as [$df, $dr]) {
                    for ($f = $f0 + $df, $r = $r0 + $dr; $onBoard($f, $r); $f += $df, $r += $dr) {
                        $add($f, $r);
                        if ($this->board[$r * 9 + $f]) {
                            break;
                        }
                    }
                }
                break;
            case 'c':
                foreach (self::ORTHO as [$df, $dr]) {
                    $screen = false;
                    for ($f = $f0 + $df, $r = $r0 + $dr; $onBoard($f, $r); $f += $df, $r += $dr) {
                        $occupant = $this->board[$r * 9 + $f];
                        if (!$screen) {
                            $occupant ? $screen = true : $add($f, $r);
                        } elseif ($occupant) {
                            if ($occupant['color'] !== $color) {
                                $out[] = $r * 9 + $f;
                            }
                            break;
                        }
                    }
                }
                break;
            case 'p':
                $fwd = $color === 'r' ? 1 : -1;
                if ($onBoard($f0, $r0 + $fwd)) {
                    $add($f0, $r0 + $fwd);
                }
                if ($crossed($r0)) {
                    foreach ([-1, 1] as $df) {
                        if ($onBoard($f0 + $df, $r0)) {
                            $add($f0 + $df, $r0);
                        }
                    }
                }
                break;
        }

        return $out;
    }

    private function kingIndex(string $color): int
    {
        foreach ($this->board as $i => $p) {
            if ($p && $p['type'] === 'k' && $p['color'] === $color) {
                return $i;
            }
        }
        return -1;
    }

    private function inCheck(string $color): bool
    {
        $king = $this->kingIndex($color);
        foreach ($this->board as $i => $p) {
            if ($p && $p['color'] !== $color && in_array($king, $this->pseudoMoves($i), true)) {
                return true;
            }
        }
        return false;
    }

    private function generalsFace(): bool
    {
        $red = $this->kingIndex('r');
        $black = $this->kingIndex('b');
        if ($red < 0 || $black < 0 || $red % 9 !== $black % 9) {
            return false;
        }
        for ($i = $red + 9; $i < $black; $i += 9) {
            if ($this->board[$i]) {
                return false;
            }
        }
        return true;
    }

    /** Legal moves of the side to move, as [from, to] pairs. */
    private function legalMoves(): array
    {
        $color = $this->turn;
        $legal = [];

        foreach ($this->board as $from => $piece) {
            if (!$piece || $piece['color'] !== $color) {
                continue;
            }
            foreach ($this->pseudoMoves($from) as $to) {
                $captured = $this->board[$to];
                // Safety never depends on a hidden identity: the mover keeps its role while tested.
                $role = $this->role($from);
                $this->board[$to] = ['color' => $color, 'type' => $role, 'hidden' => false];
                $this->board[$from] = null;
                $safe = !$this->generalsFace() && !$this->inCheck($color);
                $this->board[$from] = $piece;
                $this->board[$to] = $captured;
                if ($safe) {
                    $legal[] = [$from, $to];
                }
            }
        }

        return $legal;
    }
}
