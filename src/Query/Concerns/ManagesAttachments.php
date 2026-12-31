<?php

namespace Jcf\Auvo\Query\Concerns;

use Jcf\Auvo\Exceptions\AuvoException;

trait ManagesAttachments
{
    /**
     * Envia anexos para o registro selecionado por `find()`.
     *
     * @param  list<array{name: string, file: string}>  $attachments  Nome com extensão e conteúdo em base64
     * @param  bool  $replaceExisting  Remove antes os anexos enviados por esta integração
     * @return array<array-key, mixed>
     *
     * @throws AuvoException
     */
    public function attach(array $attachments, bool $replaceExisting = false): array
    {
        return $this->client->send('PUT', $this->resourceUri('/attachments'), [
            'removeAllAttachmentsInsertedByMe' => $replaceExisting,
            'attachments' => $attachments,
        ]);
    }
}
