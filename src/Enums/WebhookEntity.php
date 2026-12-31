<?php

namespace Jcf\Auvo\Enums;

enum WebhookEntity: int
{
    case User = 1;
    case Task = 4;
    case Customer = 7;
    case Equipment = 29;
    case Ticket = 62;
}
