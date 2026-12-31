<?php

namespace Jcf\Auvo\Query;

use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;

/**
 * Consulta genérica, para sub-rotas e para rotas que o pacote ainda não cobre.
 */
class ResourceQuery extends QueryBuilder
{
    use CreatesRecords, DeletesRecords, UpdatesRecords, UpsertsRecords;
}
