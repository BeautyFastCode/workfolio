<?php

declare(strict_types=1);

namespace App\Portfolio\Shared\Infrastructure\Persistence\Doctrine\Entity;

use App\Shared\Domain\LocaleEnum;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\IconableInterface;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\IconableTrait;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\PositionableInterface;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\PositionableTrait;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\TimestampableInterface;
use App\Shared\Infrastructure\Persistence\Doctrine\Behavior\TimestampableTrait;
use App\Shared\Infrastructure\Persistence\Doctrine\Entity\BaseEntity;
use App\Shared\Infrastructure\Persistence\Doctrine\Translation\TranslatableInterface;
use App\Shared\Infrastructure\Persistence\Doctrine\Translation\TranslatableTrait;
use App\Shared\Infrastructure\Persistence\Doctrine\Validation\UniqueTranslationLocales;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements TranslatableInterface<TechnologyItemTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'app_technology_item')]
class TechnologyItem extends BaseEntity implements IconableInterface, PositionableInterface, TranslatableInterface, TimestampableInterface
{
    use IconableTrait;
    use PositionableTrait;
    use TimestampableTrait;

    /**
     * @use TranslatableTrait<TechnologyItemTranslation>
     */
    use TranslatableTrait;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TechnologyGroup $group;

    /**
     * @var Collection<int, TechnologyItemTranslation>
     */
    #[ORM\OneToMany(
        targetEntity: TechnologyItemTranslation::class,
        mappedBy: 'translatable',
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    #[Assert\Count(min: 1, minMessage: 'translatable.translations.min_count')]
    #[UniqueTranslationLocales]
    #[Assert\Valid]
    private Collection $translations;

    public function __construct()
    {
        parent::__construct();

        $this->initializeCreatedAt();

        $this->translations = new ArrayCollection();
    }

    public function __toString(): string
    {
        $name = $this->getName(LocaleEnum::EN) ?: $this->getName(LocaleEnum::PL);

        if (is_string($name) && trim($name) !== '') {
            return $name;
        }

        return sprintf(
            'TechnologyItem #%s',
            $this->id->toString()
        );
    }

    public function getNamePl(): ?string
    {
        return $this->getName(LocaleEnum::PL);
    }

    public function getNameEn(): ?string
    {
        return $this->getName(LocaleEnum::EN);
    }

    public function getName(LocaleEnum $locale): ?string
    {
        $translation = $this->getTranslation($locale);

        if ($translation instanceof TechnologyItemTranslation) {
            return $translation->getName();
        }

        return null;
    }

    public function getGroup(): TechnologyGroup
    {
        return $this->group;
    }

    public function setGroup(TechnologyGroup $group): void
    {
        $this->group = $group;
    }
}
