<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Momentum\AthleteInterface;
use App\Momentum\HeartRate;
use App\Momentum\Pace;
use App\Momentum\Power;

final readonly class AthleteRepository
{
    public function __construct(private UserRepository $users)
    {
    }

    public function getByStravaId(int $id): AthleteInterface
    {
        $user = $this->users->findByStravaId($id);
        assert($user instanceof User);

        $athlete = new class($user) implements AthleteInterface {
            public function __construct(private User $user)
            {
            }

            public function getId(): int
            {
                return $this->user->getStravaId();
            }

            public function getName(): string
            {
                return $this->user->getName();
            }

            public function getRunTreshold(): Pace
            {
                return $this->user->getRunTreshold();
            }

            public function getCyclingTreshold(): Power
            {
                return $this->user->getCyclingTreshold();
            }

            public function getMaxHeartRate(): HeartRate
            {
                return $this->user->getMaxHeartRate();
            }

            public function getProfilePicture(): string
            {
                return $this->user->getProfilePictureMedium();
            }

            public function isConfigured(): bool
            {
                throw new \Exception('Not implemented');
            }

            public function toArray(): array
            {
                throw new \Exception('Not implemented');
            }
        };

        return $athlete;
    }
}
