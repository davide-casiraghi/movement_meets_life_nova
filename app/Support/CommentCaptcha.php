<?php

namespace App\Support;

/**
 * The small sum to solve before publishing a comment.
 *
 * The answers stay in the session, never in the page. Each sum is valid once,
 * and a few are kept so that articles open in several tabs all work.
 */
class CommentCaptcha
{
    private const SESSION_KEY = 'comment_captcha';

    private const MAX_OPEN = 10;

    /** @return array{id: string, a: int, b: int} */
    public static function create(): array
    {
        $id = bin2hex(random_bytes(8));
        $a = random_int(1, 9);
        $b = random_int(1, 9);

        $open = session(self::SESSION_KEY, []);
        $open[$id] = $a + $b;
        session([self::SESSION_KEY => array_slice($open, -self::MAX_OPEN, null, true)]);

        return ['id' => $id, 'a' => $a, 'b' => $b];
    }

    /** Checks the answer; the sum can't be used again, whatever the result. */
    public static function check(mixed $id, mixed $answer): bool
    {
        $open = session(self::SESSION_KEY, []);

        if (! is_string($id) || ! isset($open[$id])) {
            return false;
        }

        $expected = $open[$id];
        unset($open[$id]);
        session([self::SESSION_KEY => $open]);

        return is_scalar($answer) && trim((string) $answer) === (string) $expected;
    }
}
