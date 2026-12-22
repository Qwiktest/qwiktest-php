<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/** 404: unknown path or id, or an id from another workspace (sandbox keys see only sample tests). */
class NotFoundException extends QwiktestException
{
}
