<?php

namespace Bayfront\BonesService\Rbac;

use Bayfront\ArrayHelpers\Arr;

class Totp
{

    /** @var array<string, mixed> */
    private array $totp;

    /**
     * @param array<string, mixed> $totp
     */
    public function __construct(array $totp)
    {
        $this->totp = $totp;
    }

    /**
     * Get entire TOTP array.
     *
     * @return array<string, mixed>
     */
    public function getTotp(): array
    {
        return $this->totp;
    }

    /**
     * Get created_at timestamp.
     *
     * @return int
     */
    public function getCreatedAt(): int
    {
        /** @var int $created_at */
        $created_at = Arr::get($this->totp, 'created_at', 0);
        return $created_at;
    }

    /**
     * Get expires_at timestamp.
     *
     * @return int
     */
    public function getExpiresAt(): int
    {
        /** @var int $expires_at */
        $expires_at = Arr::get($this->totp, 'expires_at', 0);
        return $expires_at;
    }

    /**
     * Get TOTP value.
     *
     * @return string
     */
    public function getValue(): string
    {
        /** @var string $value */
        $value = Arr::get($this->totp, 'value', '');
        return $value;
    }

}