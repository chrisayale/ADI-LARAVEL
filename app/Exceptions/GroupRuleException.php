<?php

namespace App\Exceptions;

/** A rule of an AVEC or a tontine is not respected; the message is shown to the user. */
class GroupRuleException extends \RuntimeException
{
    public static function unless(bool $respected, string $key, array $values = []): void
    {
        if (! $respected) {
            throw new self(__($key, $values));
        }
    }

    public function render($request)
    {
        return back()->withInput()->withErrors(['rule' => $this->getMessage()]);
    }

    public function report(): bool
    {
        return false; // expected: nothing to log
    }
}
