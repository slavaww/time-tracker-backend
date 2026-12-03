<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Symfony\Bridge\Doctrine\Types\AbstractUidType;
use Symfony\Component\Uid\Uuid;

/**
 * Stores UUIDs as CHAR(36) so API Platform can match IRI identifiers.
 */
final class UuidStringType extends AbstractUidType
{
    public const NAME = 'uuid_string';

    public function getName(): string
    {
        return self::NAME;
    }

    protected function getUidClass(): string
    {
        return Uuid::class;
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 36, 'fixed' => true]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof Uuid) {
            return $value->toRfc4122();
        }
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new \InvalidArgumentException('UUID column expects a UUID or string.');
        }

        return Uuid::fromString($value)->toRfc4122();
    }
}
