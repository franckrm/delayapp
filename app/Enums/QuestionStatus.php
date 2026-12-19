<?php

namespace App\Enums;

enum QuestionStatus: string
{
    /** Visível apenas para o autor. */
    case Private = 'private';

    /** Enviada pelo autor para o banco público, aguardando um administrador. */
    case Pending = 'pending';

    /** Disponível para todos os usuários. */
    case Published = 'published';

    /** Recusada por um administrador; continua disponível para o autor. */
    case Rejected = 'rejected';
}
