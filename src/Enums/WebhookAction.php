<?php

namespace Jcf\Auvo\Enums;

enum WebhookAction: int
{
    case Created = 1;
    case Updated = 2;
    case Deleted = 3;
}
