<?php

namespace App\Support\CoUp;

/**
 * Server-side Cờ úp (揭棋) rules engine: a faithful port of public/js/coup.js.
 *
 * Squares are indices 0..89 (rank * 9 + file) and named "a0".."i9" like the JS engine.
 * toArray() is the SECRET state (identities of face-down pieces); publicState() is what
 * browsers get: face-down pieces carry only the piece they *move like* (their starting
 * square), which is already visible on the board, so nothing about the deal leaks.
 * Legality never depends on a face-down piece's true identity, so clients can safely
 * run the JS engine on the public state for move highlighting.
 */
final class CoUpEngine
{
    public const RED = 'r';
    public const BLACK = 'b';
    public const DRAW_HALF_MOVES = 120;

    private const START_FEN = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR';
    private const POOL = ['r', 'r', 'n', 'n', 'b', 'b', 'a', 'a', 'c', 'c', 'p', 'p', 'p', 'p', 'p'];
    private const ORTHO = [[1, 0], [-1, 0], [0, 1], [0, -1]];
    private const DIAG = [[1, 1], [1, -1], [-1, 1], [-1, -1]];
    private const KNIGHT = [[1, 2, 0, 1], [-1, 2, 0, 1], [1, -2, 0, -1], [-1, -2, 0, -1],
                            [2, 1, 1, 0], [2, -1, 1, 0], [-2, 1, -1, 0], [-2, -1, -1, 0]];

    private static ?array $slot = null;

    /** @var array<int, array{c:string,t:string,h:bool}|null> */
    private array $board = [];
    private string $turn = self::RED;
    private int $half = 0;
    private int $full = 1;
    private array $captured = ['r' => [], 'b' => []];
    private array $history = [];
    private ?array $result = null;

    // ------------------------------------------------------------------ construction
    /** New game with a fresh cryptographically random deal. */
    public static function deal(): self
    {
        $e = new self();
        $decks = ['r' => self::secureShuffle(self::POOL), 'b' => self::secureShuffle(self::POOL)];
        $e->board = array_fill(0, 90, null);
        foreach (self::slots() as $i => $role) {
            if ($role === null) continue;
            $color = intdiv($i, 9) <= 4 ? self::RED : self::BLACK;
            $e->board[$i] = $role === 'k'
                ? ['c' => $color, 't' => 'k', 'h' => false]
                : ['c' => $color, 't' => array_pop($decks[$color]), 'h' => true];
        }
        return $e;
    }

    /** Restores the SECRET state saved by toArray(). */
    public static function fromArray(array $s): self
    {
        $e = new self();
        $e->board = array_map(static function ($code) {
            if ($code === '' || $code === null) return null;
            $ch = $code[0];
            return ['c' => ctype_upper($ch) ? self::RED : self::BLACK, 't' => strtolower($ch), 'h' => (($code[1] ?? '') === '?')];
        }, $s['board']);
        $e->turn = ($s['turn'] ?? 'r') === self::BLACK ? self::BLACK : self::RED;
        $e->half = (int) ($s['half'] ?? 0);
        $e->full = max(1, (int) ($s['full'] ?? 1));
        $e->captured = $s['captured'] ?? ['r' => [], 'b' => []];
        $e->history = $s['history'] ?? [];
        $e->result = $s['result'] ?? null;
        return $e;
    }

    /** SECRET full state (same shape as CoUp#exportState in JS). Server-side storage only. */
    public function toArray(): array
    {
        return $this->export(false);
    }

    /**
     * State safe to send to any browser (players and spectators alike).
     * A face-down piece is written as the piece it moves like + '?'.
     * $roomResult: result already recorded on the room row (timeout, ...) when the engine itself has none.
     */
    public function publicState(?array $roomResult = null): array
    {
        $s = $this->export(true);
        if (!$s['result'] && $roomResult) $s['result'] = $roomResult;
        return $s;
    }

    private function export(bool $public): array
    {
        $slots = self::slots();
        $board = [];
        foreach ($this->board as $i => $p) {
            if (!$p) { $board[] = ''; continue; }
            $type = ($public && $p['h']) ? $slots[$i] : $p['t'];
            $board[] = ($p['c'] === self::RED ? strtoupper($type) : $type) . ($p['h'] ? '?' : '');
        }
        return [
            'v' => 1,
            'board' => $board,
            'turn' => $this->turn,
            'half' => $this->half,
            'full' => $this->full,
            'captured' => $this->captured,
            'history' => $this->history,
            'result' => $this->result,
        ];
    }

    // ------------------------------------------------------------------ helpers
    private static function slots(): array
    {
        if (self::$slot !== null) return self::$slot;
        $slot = array_fill(0, 90, null);
        foreach (explode('/', self::START_FEN) as $n => $row) {
            $rank = 9 - $n;
            $f = 0;
            foreach (str_split($row) as $ch) {
                if (ctype_digit($ch)) { $f += (int) $ch; continue; }
                $slot[$rank * 9 + $f] = strtolower($ch);
                $f++;
            }
        }
        return self::$slot = $slot;
    }

    private static function secureShuffle(array $a): array
    {
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }
        return $a;
    }

    private static function name(int $i): string { return 'abcdefghi'[$i % 9] . intdiv($i, 9); }

    private static function index(?string $sq): int
    {
        if (!is_string($sq) || !preg_match('/^[a-i][0-9]$/', $sq)) return -1;
        return (int) $sq[1] * 9 + strpos('abcdefghi', $sq[0]);
    }

    private static function swap(string $c): string { return $c === self::RED ? self::BLACK : self::RED; }
    private static function onBoard(int $f, int $r): bool { return $f >= 0 && $f < 9 && $r >= 0 && $r < 10; }
    private static function inPalace(string $c, int $f, int $r): bool
    {
        return $f >= 3 && $f <= 5 && ($c === self::RED ? $r <= 2 : $r >= 7);
    }
    private static function crossed(string $c, int $r): bool { return $c === self::RED ? $r >= 5 : $r <= 4; }

    private function role(int $i): ?string
    {
        $p = $this->board[$i] ?? null;
        if (!$p) return null;
        return $p['h'] ? self::slots()[$i] : $p['t'];
    }

    // ------------------------------------------------------------------ queries
    public function turn(): string { return $this->turn; }

    public function version(): int { return count($this->history); }

    /** Plain xiangqi FEN of the visible board (face-down pieces shown by their role). Leaks nothing. */
    public function fen(): string
    {
        $rows = [];
        for ($r = 9; $r >= 0; $r--) {
            $row = '';
            $empty = 0;
            for ($f = 0; $f < 9; $f++) {
                $i = $r * 9 + $f;
                $p = $this->board[$i];
                if (!$p) { $empty++; continue; }
                if ($empty) { $row .= $empty; $empty = 0; }
                $role = $this->role($i);
                $row .= $p['c'] === self::RED ? strtoupper($role) : $role;
            }
            if ($empty) $row .= $empty;
            $rows[] = $row;
        }
        return implode('/', $rows) . ' ' . $this->turn . ' - - ' . $this->half . ' ' . $this->full;
    }

    // ------------------------------------------------------------------ move generation
    private function addMove(array &$out, int $from, int $to, string $color): void
    {
        $q = $this->board[$to];
        if (!$q || $q['c'] !== $color) $out[] = [$from, $to];
    }

    private function pseudo(int $from, array &$out): void
    {
        $b = $this->board;
        $p = $b[$from];
        $color = $p['c'];
        $role = $this->role($from);
        $f0 = $from % 9;
        $r0 = intdiv($from, 9);
        $fwd = $color === self::RED ? 1 : -1;

        switch ($role) {
            case 'k':
                foreach (self::ORTHO as [$df, $dr]) {
                    $f = $f0 + $df; $r = $r0 + $dr;
                    if (self::onBoard($f, $r) && self::inPalace($color, $f, $r)) $this->addMove($out, $from, $r * 9 + $f, $color);
                }
                break;
            case 'a':
                foreach (self::DIAG as [$df, $dr]) {
                    $f = $f0 + $df; $r = $r0 + $dr;
                    if (!self::onBoard($f, $r)) continue;
                    if ($p['h'] && !self::inPalace($color, $f, $r)) continue;
                    $this->addMove($out, $from, $r * 9 + $f, $color);
                }
                break;
            case 'b':
                foreach (self::DIAG as [$df, $dr]) {
                    $f = $f0 + 2 * $df; $r = $r0 + 2 * $dr;
                    if (!self::onBoard($f, $r)) continue;
                    if ($p['h'] && self::crossed($color, $r)) continue;
                    if ($b[($r0 + $dr) * 9 + $f0 + $df]) continue; // elephant eye
                    $this->addMove($out, $from, $r * 9 + $f, $color);
                }
                break;
            case 'n':
                foreach (self::KNIGHT as [$df, $dr, $lf, $lr]) {
                    $f = $f0 + $df; $r = $r0 + $dr;
                    if (!self::onBoard($f, $r)) continue;
                    if ($b[($r0 + $lr) * 9 + $f0 + $lf]) continue; // horse leg
                    $this->addMove($out, $from, $r * 9 + $f, $color);
                }
                break;
            case 'r':
                foreach (self::ORTHO as [$df, $dr]) {
                    for ($k = 1; ; $k++) {
                        $f = $f0 + $df * $k; $r = $r0 + $dr * $k;
                        if (!self::onBoard($f, $r)) break;
                        $i = $r * 9 + $f;
                        $this->addMove($out, $from, $i, $color);
                        if ($b[$i]) break;
                    }
                }
                break;
            case 'c':
                foreach (self::ORTHO as [$df, $dr]) {
                    $screen = false;
                    for ($k = 1; ; $k++) {
                        $f = $f0 + $df * $k; $r = $r0 + $dr * $k;
                        if (!self::onBoard($f, $r)) break;
                        $i = $r * 9 + $f;
                        if (!$screen) {
                            if (!$b[$i]) $this->addMove($out, $from, $i, $color); else $screen = true;
                        } elseif ($b[$i]) {
                            if ($b[$i]['c'] !== $color) $out[] = [$from, $i];
                            break;
                        }
                    }
                }
                break;
            case 'p':
                if (self::onBoard($f0, $r0 + $fwd)) $this->addMove($out, $from, ($r0 + $fwd) * 9 + $f0, $color);
                if (self::crossed($color, $r0)) {
                    if (self::onBoard($f0 - 1, $r0)) $this->addMove($out, $from, $r0 * 9 + $f0 - 1, $color);
                    if (self::onBoard($f0 + 1, $r0)) $this->addMove($out, $from, $r0 * 9 + $f0 + 1, $color);
                }
                break;
        }
    }

    private function kingIndex(string $color): int
    {
        foreach ($this->board as $i => $p) {
            if ($p && $p['c'] === $color && $p['t'] === 'k') return $i;
        }
        return -1;
    }

    private function isAttacked(int $target, string $byColor): bool
    {
        foreach ($this->board as $i => $p) {
            if (!$p || $p['c'] !== $byColor) continue;
            $moves = [];
            $this->pseudo($i, $moves);
            foreach ($moves as $m) if ($m[1] === $target) return true;
        }
        return false;
    }

    private function generalsFace(): bool
    {
        $rk = $this->kingIndex(self::RED);
        $bk = $this->kingIndex(self::BLACK);
        if ($rk < 0 || $bk < 0 || $rk % 9 !== $bk % 9) return false;
        for ($i = $rk + 9; $i < $bk; $i += 9) if ($this->board[$i]) return false;
        return true;
    }

    private function kingSafe(string $color): bool
    {
        $k = $this->kingIndex($color);
        return $k >= 0 && !$this->generalsFace() && !$this->isAttacked($k, self::swap($color));
    }

    /** @return array<int, array{0:int,1:int}> */
    private function legal(string $color): array
    {
        $out = [];
        for ($i = 0; $i < 90; $i++) {
            $p = $this->board[$i];
            if (!$p || $p['c'] !== $color) continue;
            $pseudo = [];
            $this->pseudo($i, $pseudo);
            foreach ($pseudo as [$from, $to]) {
                $cap = $this->board[$to];
                $this->board[$to] = $p;
                $this->board[$from] = null;
                $ok = $this->kingSafe($color);
                $this->board[$from] = $p;
                $this->board[$to] = $cap;
                if ($ok) $out[] = [$from, $to];
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ play
    public function inCheck(): bool
    {
        $k = $this->kingIndex($this->turn);
        return $k >= 0 && $this->isAttacked($k, self::swap($this->turn));
    }

    private function noMoves(): bool { return count($this->legal($this->turn)) === 0; }

    public function gameOver(): bool
    {
        return $this->result !== null || $this->half >= self::DRAW_HALF_MOVES || $this->noMoves();
    }

    /** ['winner' => 'r'|'b'|null, 'reason' => 'checkmate'|'stalemate'|'draw'|'resign'] or null. */
    public function result(): ?array
    {
        if ($this->result) return $this->result;
        if ($this->half >= self::DRAW_HALF_MOVES) return ['winner' => null, 'reason' => 'draw'];
        if ($this->noMoves()) {
            return ['winner' => self::swap($this->turn), 'reason' => $this->inCheck() ? 'checkmate' : 'stalemate'];
        }
        return null;
    }

    /** Room.result convention: '1' host (red) won, '-1' guest (black) won, '0' draw. */
    public function roomResult(): ?string
    {
        $r = $this->result();
        if (!$r) return null;
        return $r['winner'] === null ? '0' : ($r['winner'] === self::RED ? '1' : '-1');
    }

    /** Plays from/to for the side to move. Returns the (public) move record, or null if illegal. */
    public function move(string $fromSq, string $toSq): ?array
    {
        if ($this->gameOver()) return null;
        $from = self::index($fromSq);
        $to = self::index($toSq);
        if ($from < 0 || $to < 0) return null;
        $ok = false;
        foreach ($this->legal($this->turn) as $m) {
            if ($m[0] === $from && $m[1] === $to) { $ok = true; break; }
        }
        if (!$ok) return null;

        $p = $this->board[$from];
        $q = $this->board[$to];
        $record = [
            'color' => $p['c'],
            'from' => self::name($from),
            'to' => self::name($to),
            'piece' => $this->role($from),
            'hidden' => $p['h'],
            'capturedHidden' => $q ? $q['h'] : false,
            'flags' => ($q ? 'c' : 'n') . ($p['h'] ? 'u' : ''),
        ];
        if ($q) {
            $this->captured[$q['c']][] = ['type' => $q['t'], 'wasHidden' => $q['h'], 'square' => $record['to']];
            $record['captured'] = $q['t'];      // a captured face-down piece is turned over
        }
        if ($p['h']) {
            $p['h'] = false;
            $record['revealed'] = $p['t'];
        }
        $record['piece'] = $p['t'];
        $this->board[$to] = $p;
        $this->board[$from] = null;

        $this->half = ($q || isset($record['revealed'])) ? 0 : $this->half + 1;
        if ($this->turn === self::BLACK) $this->full++;
        $this->turn = self::swap($this->turn);
        $record['check'] = $this->inCheck();
        $this->history[] = $record;
        return $record;
    }

    public function resign(string $color): bool
    {
        if ($this->gameOver()) return false;
        $this->history[] = ['color' => $color, 'resign' => true, 'from' => null, 'to' => null, 'flags' => 'x'];
        $this->result = ['winner' => self::swap($color), 'reason' => 'resign'];
        return true;
    }
}
