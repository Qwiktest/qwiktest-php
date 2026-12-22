<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** A webhook's signature or timestamp did not check out. Answer 400 and do not trust the body. */
class SignatureVerificationException extends QwiktestException
{
    public function __construct(string $message)
    {
        parent::__construct('SIGNATURE_INVALID', $message);
    }
}
