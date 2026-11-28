<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MealTime;
use App\Repository\EatenMealRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A meal actually eaten, recorded in the journal independently from the weekly planning.
 */
#[ORM\Entity(repositoryClass: EatenMealRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_EATEN_MEAL_SLOT', fields: ['date', 'time'])]
#[UniqueEntity(fields: ['date', 'time'], message: 'journal.validation.slot_unique', errorPath: 'time')]
class EatenMeal
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $date = null;

    #[ORM\Column(enumType: MealTime::class)]
    #[Assert\NotNull]
    private ?MealTime $time = null;

    /**
     * @var Collection<int, Dish>
     */
    #[ORM\ManyToMany(targetEntity: Dish::class, inversedBy: 'eatenMeals')]
    #[ORM\OrderBy([
        'name' => 'ASC',
    ])]
    #[Assert\Count(min: 1, minMessage: 'journal.validation.dishes_required')]
    private Collection $dishes;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    public function __construct()
    {
        $this->dishes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(?\DateTimeImmutable $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getTime(): ?MealTime
    {
        return $this->time;
    }

    public function setTime(?MealTime $time): static
    {
        $this->time = $time;

        return $this;
    }

    /**
     * @return Collection<int, Dish>
     */
    public function getDishes(): Collection
    {
        return $this->dishes;
    }

    public function addDish(Dish $dish): static
    {
        if (! $this->dishes->contains($dish)) {
            $this->dishes->add($dish);
        }

        return $this;
    }

    public function removeDish(Dish $dish): static
    {
        $this->dishes->removeElement($dish);

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }
}
