<?php

namespace Tests\Unit\Support;

use App\Support\HiddenXiangqi;
use PHPUnit\Framework\TestCase;

class HiddenXiangqiTest extends TestCase
{
    private const DECK = ['r', 'r', 'n', 'n', 'b', 'b', 'a', 'a', 'c', 'c', 'p', 'p', 'p', 'p', 'p'];

    private function game(): HiddenXiangqi
    {
        return HiddenXiangqi::replay(['r' => self::DECK, 'b' => self::DECK]);
    }

    public function test_face_down_piece_moves_like_its_square(): void
    {
        // The piece dealt to b2 is really a chariot or horse etc., but moves as a cannon.
        $game = $this->game();

        $this->assertTrue($game->apply('b2e2'));
        $this->assertSame(1, $game->ply());
        $this->assertNotContains('e2', $game->hiddenSquares());
    }

    public function test_general_cannot_leave_the_board(): void
    {
        $game = $this->game();
        foreach (['e0e1', 'e9e8', 'e1e0', 'e8e9'] as $move) {
            $this->assertTrue($game->apply($move), $move);
        }
        $this->assertFalse($game->apply('e0f0')); // occupied by its own piece
    }

    public function test_rejects_malformed_and_illegal_moves(): void
    {
        $game = $this->game();

        $this->assertFalse($game->apply('z9z9'));
        $this->assertFalse($game->apply('a0a9'));
        $this->assertSame(0, $game->ply());
    }
}
