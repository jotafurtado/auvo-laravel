<?php

namespace Jcf\Auvo\Enums;

/**
 * Valores aceitos pelo filtro `status` de tarefas.
 */
enum TaskStatusFilter: int
{
    case NotFinished = 0;
    case AutoFinished = 1;
    case ManuallyFinished = 2;
    case Finished = 3;
    case All = 4;
    case WithPendency = 5;
    case StartedOrFinished = 6;
    case InExecution = 7;
}
