<?php
declare(strict_types=1);

namespace LotGD2\Entity\Mapped;


use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Dunglas\DoctrineJsonOdm\Type\JsonbDocumentType;
use Dunglas\DoctrineJsonOdm\Type\JsonDocumentType;
use LotGD2\Doctrine\ClassNameType;
use LotGD2\Entity\Battle\ProtoBuff;
use LotGD2\Entity\Character\SpecialtySkill;
use LotGD2\Entity\Common\PropertyTrait;
use LotGD2\Entity\Contract\PropertyInterface;
use LotGD2\Game\Race\RaceInterface;
use LotGD2\Repository\SpecialtyRepository;
use Stringable;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @template TConfig of array<string, mixed> = array<string, mixed>
 */
#[ORM\Entity(repositoryClass: SpecialtyRepository::class)]
#[ORM\Index(fields: ["name"])]
class Specialty implements Stringable, PropertyInterface
{
    use PropertyTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private(set) ?int $id = null;

    /**
     * @param string|null $name
     * @param string|null $description
     * @param string|null $selectionText
     * @param null|class-string<RaceInterface<TConfig>> $className
     * @param array $skills
     * @param array $configuration
     * @param array<string, mixed>|null $properties
     */
    public function __construct(
        #[ORM\Column(length: 255)]
        #[Assert\NotBlank()]
        public ?string $name = null {
            get => $this->name;
            set => $value;
        },

        #[ORM\Column(type: Types::TEXT)]
        #[Assert\NotBlank()]
        public ?string $description = null {
            get => $this->description;
            set => $value;
        },

        #[ORM\Column(type: Types::TEXT)]
        #[Assert\NotBlank()]
        public ?string $selectionText = null {
            get => $this->selectionText;
            set => $value;
        },

        #[ORM\Column(type: ClassNameType::NAME, length: 255, nullable: true)]
        #[Assert\NotBlank()]
        public ?string $className = null {
            get => $this->className;
            set => $value;
        },

        /**
         * @var list<SpecialtySkill>
         */
        #[ORM\Column(type: JsonbDocumentType::NAME)]
        #[Assert\NotBlank()]
        public array $skills = [] {
            get => $this->skills;
            set => $value;
        },

        /**
         * @var TConfig
         */
        #[ORM\Column(type: Types::JSONB)]
        #[Assert\NotBlank()]
        public array $configuration = [] {
            get => $this->configuration;
            set => $value;
        },

        #[ORM\Column(type: Types::JSONB)]
        #[Assert\NotBlank()]
        public ?array $properties = [] {
            get => $this->properties;
            set(?array $value) => $value;
        },
    ) {

    }

    public function __toString(): string
    {
        return "<Speciality#{$this->id} {$this->name}>";
    }
}