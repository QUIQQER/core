<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;
use QUI\Projects\Media\Image;

final class UserGetAvatarEvent
{
    public function __construct(
        public readonly User $User,
        private ?Image $Image = null
    ) {
    }

    public function getImage(): ?Image
    {
        return $this->Image;
    }

    public function setImage(?Image $Image): void
    {
        $this->Image = $Image;
    }
}
