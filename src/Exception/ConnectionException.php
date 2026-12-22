<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** No reply: network failure or timeout, after the retries ran out. */
class ConnectionException extends QwiktestException
{
}
