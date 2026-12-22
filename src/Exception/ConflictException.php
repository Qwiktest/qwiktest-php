<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** 409: idempotency clash, or the student / test is not in a state that allows this. */
class ConflictException extends QwiktestException
{
}
