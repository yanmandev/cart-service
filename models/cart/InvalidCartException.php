<?php

declare(strict_types=1);

namespace app\models\cart;

use DomainException;

/**
 * Корзину нельзя рассчитать из-за ошибки во входных данных: пустая корзина, неизвестный товар,
 * неположительное количество. В API превращается в ответ 422.
 */
final class InvalidCartException extends DomainException
{
}
