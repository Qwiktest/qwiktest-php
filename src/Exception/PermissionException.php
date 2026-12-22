<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** 402 / 403: the plan, the key's scopes, its IP rules or the test's launch settings do not allow this. */
class PermissionException extends QwiktestException
{
}
