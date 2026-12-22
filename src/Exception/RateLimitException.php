<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** 429: too many requests (retried for you), or the monthly cap is used up (not retried). */
class RateLimitException extends QwiktestException
{
}
