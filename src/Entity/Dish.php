<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DishCategory;
use App\Enum\DishKind;
use App\Repository\DishRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DishRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_DISH_NAME', fields: ['name'])]
#[UniqueEntity(fields: ['name'], message: 'dish.validation.name_unique')]
class Dish
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 20, enumType: DishKind::class)]
    #[Assert\NotNull]
    private ?DishKind $kind = DishKind::Complete;

    #[ORM\Column(length: 20, nullable: true, enumType: DishCategory::class)]
    #[Assert\When(
        expression: 'this.isComponent()',
        constraints: [new Assert\NotNull(message: 'dish.validation.category_required')]
    )]
    private ?DishCategory $category = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * @var Collection<int, EatenMeal>
     */
    #[ORM\ManyToMany(targetEntity: EatenMeal::class, mappedBy: 'dishes')]
    private Collection $eatenMeals;

    public function __construct()
    {
        $this->eatenMeals = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getKind(): ?DishKind
    {
        return $this->kind;
    }

    /**
     * A complete meal has no category, so switching to it drops the current one.
     */
    public function setKind(?DishKind $kind): static
    {
        $this->kind = $kind;

        if ($kind === DishKind::Complete) {
            $this->category = null;
        }

        return $this;
    }

    public function isComponent(): bool
    {
        return $this->kind === DishKind::Component;
    }

    public function getCategory(): ?DishCategory
    {
        return $this->category;
    }

    /**
     * Ignored for a complete meal, which has no category.
     */
    public function setCategory(?DishCategory $category): static
    {
        $this->category = $this->kind === DishKind::Complete ? null : $category;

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

    /**
     * @return Collection<int, EatenMeal>
     */
    public function getEatenMeals(): Collection
    {
        return $this->eatenMeals;
    }
}
