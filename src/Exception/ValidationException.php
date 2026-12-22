<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** 400 / 405 / 413 / 415: the request itself is wrong. Fix it; retrying will not help. */
class ValidationException extends QwiktestException
{
}
