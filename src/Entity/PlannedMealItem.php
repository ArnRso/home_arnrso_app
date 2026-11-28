<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MealTime;
use App\Repository\PlannedMealItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A dish planned for a given meal slot (day + time) of the weekly menu.
 */
#[ORM\Entity(repositoryClass: PlannedMealItemRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_PLANNED_SLOT_DISH', fields: ['date', 'time', 'dish'])]
class PlannedMealItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $date;

    #[ORM\Column(enumType: MealTime::class)]
    private MealTime $time;

    #[ORM\ManyToOne(targetEntity: Dish::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Dish $dish;

    public function __construct(\DateTimeImmutable $date, MealTime $time, Dish $dish)
    {
        $this->date = $date;
        $this->time = $time;
        $this->dish = $dish;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getTime(): MealTime
    {
        return $this->time;
    }

    public function getDish(): Dish
    {
        return $this->dish;
    }
}
