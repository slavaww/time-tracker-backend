<?php

declare(strict_types=1);

namespace App\Doctrine;

use App\Entity\User;

interface OwnedByUser
{
    public function getUser(): ?User;

    public function assignUser(User $user): void;
}
