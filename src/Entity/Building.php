<?php

namespace App\Entity;

use App\Entity\Enums\BuildingState;
use App\Entity\Enums\NetworkConnectionType;
use App\Entity\Enums\TechnicalStatus;
use App\Entity\Interfaces\MeasurementDataInterface;
// use App\Entity\Traits\HasReplyTrait;
use App\Entity\Traits\ClientTrait;
use App\Entity\Traits\MeasurementDataTrait;
use App\Entity\Traits\NameToStringTrait;
use App\Repository\BuildingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints as DoctrineAssert;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BuildingRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[DoctrineAssert\UniqueEntity(fields: ['name', 'project'], message: 'Ya existe en el proyecto una obra con este nombre.', errorPath: 'name')]
/**
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.UnusedPrivateField)
 */
class Building implements MeasurementDataInterface
{
    use NameToStringTrait;
    use MeasurementDataTrait;
    use ClientTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $state;

    #[Assert\Choice(
        choices: BuildingState::CHOICES,
        message: 'Seleccione un estado de obra.'
    )]
    private BuildingState $enumState;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $stopReason = null;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $estimatedValueEquipment = 0;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $estimatedValueOther = 0;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $approvedValueConstruction = 0;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $approvedValueEquipment = 0;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $approvedValueOther = 0;

    #[ORM\ManyToOne(inversedBy: 'buildings')]
    #[ORM\JoinColumn(nullable: true)]
    #[Assert\Valid]
    #[Assert\NotBlank(message: 'Seleccione o cree el proyecto al cual pertenece la obra.')]
    private ?Project $project = null;

    /**
     * @var Collection<int, DraftsmanBuilding>
     */
    #[ORM\OneToMany(targetEntity: DraftsmanBuilding::class, mappedBy: 'building', cascade: ['persist'])]
    #[Assert\Valid]
    private Collection $draftsmansBuildings;

    /**
     * @var Collection<int, ConstructorCorporateEntityBuilding>
     */
    #[ORM\OneToMany(targetEntity: ConstructorCorporateEntityBuilding::class, mappedBy: 'building', cascade: ['persist'])]
    #[Assert\Valid]
    private Collection $constructorCorporateEntityBuildings;

    /**
     * @var Collection<int, DraftmanCorporateEntityBuilding>
     */
    #[ORM\OneToMany(targetEntity: DraftmanCorporateEntityBuilding::class, mappedBy: 'building', cascade: ['persist'])]
    #[Assert\Valid]
    private Collection $draftmanCorporateEntityBuildings;

    #[ORM\OneToOne(mappedBy: 'building', cascade: ['persist'])]
    #[Assert\Valid]
    private ?Land $land = null;

    /**
     * @var Collection<int, Floor>
     */
    #[ORM\OneToMany(targetEntity: Floor::class, mappedBy: 'building', cascade: ['persist', 'remove'])]
    private Collection $floors;

    #[ORM\Column(nullable: true)]
    private ?bool $isNew = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Establezca la cantidad de personas.')]
    #[Assert\Positive(message: 'El valor debe ser positivo')]
    private ?int $population = 1;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $constructionAssembly = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $constructionAssemblyComment = null;

    /**
     * @var Collection<int, LandNetworkConnection>
     */
    #[ORM\OneToMany(targetEntity: LandNetworkConnection::class, mappedBy: 'building', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $landNetworkConnections;

    #[ORM\Column(nullable: true)]
    private ?bool $hasReply = null;

    /**
     * @var Collection<int, UrbanizationEstimate>
     */
    #[ORM\OneToMany(targetEntity: UrbanizationEstimate::class, mappedBy: 'building', cascade: ['persist'])]
    private Collection $urbanizationEstimates;

    /**
     * @var Collection<int, ProjectTechnicalPreparationEstimate>
     */
    #[ORM\OneToMany(targetEntity: ProjectTechnicalPreparationEstimate::class, mappedBy: 'building', cascade: ['persist'])]
    private Collection $projectTechnicalPreparationEstimates;

    /**
     * @var Collection<int, JustValueEstimate>
     */
    #[ORM\OneToMany(targetEntity: JustValueEstimate::class, mappedBy: 'building', cascade: ['persist'])]
    private Collection $justValueEstimates;

    /**
     * @var Collection<int, BuildingSeparateConcept>
     */
    #[ORM\OneToMany(targetEntity: BuildingSeparateConcept::class, mappedBy: 'building', cascade: ['persist'])]
    #[ORM\OrderBy(['separateConcept' => \SortDirection::Ascending])]
    private Collection $buildingSeparateConcepts;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $registerAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $diagnosisAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $designAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisionDraftsmanAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisedDraftsmanAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisionInvestmenAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisedInvestmenAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisionDirectorAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revisedDirectorAt = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'El coeficiente debe ser un número positivo.')]
    private float $coefficient = 0;

    /**
     * @var Collection<int, BuildingRevision>
     */
    #[ORM\OneToMany(targetEntity: BuildingRevision::class, mappedBy: 'building')]
    private Collection $buildingRevisions;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\PositiveOrZero(message: 'El valor debe ser positivo')]
    private ?int $constructionRealValue = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $constructionRealValueComment = null;

    #[ORM\ManyToOne(inversedBy: 'buildings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank(message: 'Establezca la actividad de la obra.')]
    private ?ConstructiveAction $activity = null;

    /** @var array<mixed> */
    #[ORM\Column(type: Types::SIMPLE_ARRAY, nullable: true)]
    private array $objects = [];

    #[ORM\ManyToOne(inversedBy: 'buildings')]
    #[Assert\Valid]
    private ?Client $client = null;

    public function __construct()
    {
        $this->estimatedValueEquipment = 0;
        $this->estimatedValueOther = 0;

        $this->approvedValueConstruction = 0;
        $this->approvedValueEquipment = 0;
        $this->approvedValueOther = 0;

        // esto debe ir de la mano
        $this->setState(BuildingState::Registered);
        $this->registerAt = new \DateTimeImmutable();

        $this->draftsmansBuildings = new ArrayCollection();
        $this->constructorCorporateEntityBuildings = new ArrayCollection();
        $this->draftmanCorporateEntityBuildings = new ArrayCollection();
        $this->floors = new ArrayCollection();

        $this->hasReply = false;

        $this->population = 1;
        $this->constructionAssembly = 0;
        $this->landNetworkConnections = new ArrayCollection();
        $this->urbanizationEstimates = new ArrayCollection();
        $this->projectTechnicalPreparationEstimates = new ArrayCollection();
        $this->justValueEstimates = new ArrayCollection();
        $this->buildingSeparateConcepts = new ArrayCollection();
        $this->coefficient = 0;
        $this->buildingRevisions = new ArrayCollection();
        $this->constructionRealValue = 0;
        $this->objects = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function onSave(): void
    {
        $this->state = $this->getState()->value;
    }

    /**
     * @throws \Exception
     */
    #[ORM\PostLoad]
    public function onLoad(): void
    {
        $this->setState(BuildingState::from($this->state));
    }

    public function getState(): BuildingState
    {
        return $this->enumState;
    }

    public function setState(BuildingState $enumState): static
    {
        $this->state = '';
        $this->enumState = $enumState;

        return $this;
    }

    public function getStopReason(): ?string
    {
        return $this->stopReason;
    }

    public function setStopReason(?string $stopReason): static
    {
        $this->stopReason = $stopReason;

        return $this;
    }

    public function getEstimatedValueEquipment(): ?int
    {
        return $this->estimatedValueEquipment;
    }

    public function setEstimatedValueEquipment(?int $estimatedValueEquipment): static
    {
        $this->estimatedValueEquipment = $estimatedValueEquipment;

        return $this;
    }

    public function getEstimatedValueOther(): ?int
    {
        return $this->estimatedValueOther;
    }

    public function setEstimatedValueOther(?int $estimatedValueOther): static
    {
        $this->estimatedValueOther = $estimatedValueOther;

        return $this;
    }

    public function getEstimatedValueUrbanization(): ?int
    {
        // sumatoria de cada uno de los items de estimados de urbanizacion
        return 0;
    }

    public function getApprovedValueConstruction(): ?int
    {
        return $this->approvedValueConstruction;
    }

    public function setApprovedValueConstruction(?int $approvedValueConstruction): static
    {
        $this->approvedValueConstruction = $approvedValueConstruction;

        return $this;
    }

    public function getApprovedValueEquipment(): ?int
    {
        return $this->approvedValueEquipment;
    }

    public function setApprovedValueEquipment(?int $approvedValueEquipment): static
    {
        $this->approvedValueEquipment = $approvedValueEquipment;

        return $this;
    }

    public function getApprovedValueOther(): ?int
    {
        return $this->approvedValueOther;
    }

    public function setApprovedValueOther(?int $approvedValueOther): static
    {
        $this->approvedValueOther = $approvedValueOther;

        return $this;
    }

    public function getProjectPriceTechnicalPreparation(): ?int
    {
        return 0;
    }

    public function getTotalEstimatedValue(): int|float
    {
        return (float) $this->getConstructivePrice() + (int) $this->getEstimatedValueEquipment() + (int) $this->getEstimatedValueOther() + (int) $this->getProjectTechnicalPreparationEstimateTotalPrice();
    }

    public function getTotalApprovedValue(): ?int
    {
        return (int) $this->getApprovedValueConstruction() + (int) $this->getApprovedValueEquipment() + (int) $this->getApprovedValueOther();
    }

    // debo convertir el dinero en centavos, valores estimados y valores aprobados

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }

    /**
     * @return Collection<int, Draftsman>
     */
    public function getDraftsmans(): Collection
    {
        $draftsman = new ArrayCollection();
        foreach ($this->getDraftsmansBuildings() as $draftsmansBuilding) {
            $draftsman->add($draftsmansBuilding->getDraftsman());
        }

        return $draftsman;
    }

    public function getActiveDraftsman(): ?Draftsman
    {
        foreach ($this->getDraftsmansBuildings() as $draftsmansBuilding) {
            if (is_null($draftsmansBuilding->getFinishedAt())) {
                return $draftsmansBuilding->getDraftsman();
            }
        }

        return null;
    }

    public function addDraftsman(Draftsman $draftsman): static
    {
        $actualDraftsman = $this->getActiveDraftsman();
        if (!is_null($actualDraftsman)) {
            if ($actualDraftsman->getId() !== $draftsman->getId()) {
                $actualDraftsmanBuilding = $actualDraftsman->getDraftsmanBuildingByBuilding($this);
                $actualDraftsmanBuilding?->setFinishedAt(new \DateTimeImmutable());

                $draftsmanBuilding = new DraftsmanBuilding();
                $draftsmanBuilding->setBuilding($this);
                $draftsmanBuilding->setDraftsman($draftsman);

                $this->addDraftsmanBuilding($draftsmanBuilding);
            }
        } else {
            $draftsmanBuilding = new DraftsmanBuilding();
            $draftsmanBuilding->setBuilding($this);
            $draftsmanBuilding->setDraftsman($draftsman);

            $this->addDraftsmanBuilding($draftsmanBuilding);
        }

        return $this;
    }

    public function removeDraftsman(Draftsman $draftsman): static
    {
        $draftsmansBuildings = $draftsman->getDraftsmansBuildings();
        foreach ($draftsmansBuildings as $draftsmanBuilding) {
            if ($draftsmanBuilding->hasBuilding($this)) {
                $this->removeDraftsmansBuilding($draftsmanBuilding);

                return $this;
            }
        }

        return $this;
    }

    public function hasDraftsman(): bool
    {
        return $this->getDraftsmans()->count() > 0;
    }

    /**
     * @return Collection<int, DraftsmanBuilding>
     */
    public function getDraftsmansBuildings(): Collection
    {
        return $this->draftsmansBuildings;
    }

    public function addDraftsmanBuilding(DraftsmanBuilding $draftsmanBuilding): static
    {
        if (!$this->draftsmansBuildings->contains($draftsmanBuilding)) {
            $this->draftsmansBuildings->add($draftsmanBuilding);
        }

        return $this;
    }

    public function removeDraftsmansBuilding(DraftsmanBuilding $draftsmanBuilding): static
    {
        $this->draftsmansBuildings->removeElement($draftsmanBuilding);

        return $this;
    }

    /**
     * @return Collection<int, CorporateEntity>
     */
    public function getConstructorCorporateEntities(): Collection
    {
        $constructorCorporateEntities = new ArrayCollection();
        /** @var ConstructorCorporateEntityBuilding $constructorCcorporateEntityBuilding */
        foreach ($this->getConstructorCorporateEntityBuildings() as $constructorCcorporateEntityBuilding) {
            $constructorCorporateEntities->add($constructorCcorporateEntityBuilding->getCorporateEntity());
        }

        return $constructorCorporateEntities;
    }

    public function getActiveConstructorCorporateEntity(): ?CorporateEntity
    {
        /** @var ConstructorCorporateEntityBuilding $constructorCorporateEntityBuilding */
        foreach ($this->getConstructorCorporateEntityBuildings() as $constructorCorporateEntityBuilding) {
            if (is_null($constructorCorporateEntityBuilding->getFinishedAt())) {
                return $constructorCorporateEntityBuilding->getCorporateEntity();
            }
        }

        return null;
    }

    public function addConstructorCorporateEntity(CorporateEntity $corporateEntity): static
    {
        $actualConstructorCorporateEntity = $this->getActiveConstructorCorporateEntity();
        if (!is_null($actualConstructorCorporateEntity)) {
            if ($actualConstructorCorporateEntity->getId() !== $corporateEntity->getId()) {
                $actualConstructorCorporateEntityBuilding = $actualConstructorCorporateEntity->getConstructorCorporateEntityBuildingByBuilding($this);
                $actualConstructorCorporateEntityBuilding?->setFinishedAt(new \DateTimeImmutable());

                $this->establishConstructorCorporateEntity($corporateEntity);
            }
        } else {
            $this->establishConstructorCorporateEntity($corporateEntity);
        }

        return $this;
    }

    public function removeConstructorCorporateEntity(CorporateEntity $corporateEntity): static
    {
        $constructorCorporateEntityBuildings = $corporateEntity->getConstructorCorporateEntityBuildings();
        foreach ($constructorCorporateEntityBuildings as $corporateEntityBuilding) {
            if ($corporateEntityBuilding->hasBuilding($this)) {
                $this->removeConstructorCorporateEntityBuilding($corporateEntityBuilding);

                return $this;
            }
        }

        return $this;
    }

    public function hasConstructorCorporateEntity(): bool
    {
        return $this->getConstructorCorporateEntities()->count() > 0;
    }

    public function hasActiveConstructorCorporateEntity(): bool
    {
        return !is_null($this->getActiveConstructorCorporateEntity());
    }

    public function getActiveConstructorCorporateEntityName(): ?string
    {
        return $this->getActiveConstructorCorporateEntity()?->getName();
    }

    public function getActiveConstructorCorporateEntityId(): ?int
    {
        return $this->getActiveConstructorCorporateEntity()?->getId();
    }

    /**
     * @return Collection<int, ConstructorCorporateEntityBuilding>
     */
    public function getConstructorCorporateEntityBuildings(): Collection
    {
        return $this->constructorCorporateEntityBuildings;
    }

    public function addConstructorCorporateEntityBuilding(ConstructorCorporateEntityBuilding $corporateEntityBuilding): static
    {
        if (!$this->constructorCorporateEntityBuildings->contains($corporateEntityBuilding)) {
            $this->constructorCorporateEntityBuildings->add($corporateEntityBuilding);
        }

        return $this;
    }

    public function removeConstructorCorporateEntityBuilding(ConstructorCorporateEntityBuilding $corporateEntityBuilding): static
    {
        $this->constructorCorporateEntityBuildings->removeElement($corporateEntityBuilding);

        return $this;
    }

    /**
     * @return Collection<int, CorporateEntity>
     */
    public function getDraftmanCorporateEntities(): Collection
    {
        $draftmanCorporateEntities = new ArrayCollection();
        /** @var DraftmanCorporateEntityBuilding $draftmanCcorporateEntityBuilding */
        foreach ($this->getDraftmanCorporateEntityBuildings() as $draftmanCcorporateEntityBuilding) {
            $draftmanCorporateEntities->add($draftmanCcorporateEntityBuilding->getCorporateEntity());
        }

        return $draftmanCorporateEntities;
    }

    public function getActiveDraftmanCorporateEntity(): ?CorporateEntity
    {
        /** @var DraftmanCorporateEntityBuilding $draftmanCorporateEntityBuilding */
        foreach ($this->getDraftmanCorporateEntityBuildings() as $draftmanCorporateEntityBuilding) {
            if (is_null($draftmanCorporateEntityBuilding->getFinishedAt())) {
                return $draftmanCorporateEntityBuilding->getCorporateEntity();
            }
        }

        return null;
    }

    public function addDraftmanCorporateEntity(CorporateEntity $corporateEntity): static
    {
        $actualDraftmanCorporateEntity = $this->getActiveDraftmanCorporateEntity();
        if (!is_null($actualDraftmanCorporateEntity)) {
            if ($actualDraftmanCorporateEntity->getId() !== $corporateEntity->getId()) {
                $actualDraftmanCorporateEntityBuilding = $actualDraftmanCorporateEntity->getDraftmanCorporateEntityBuildingByBuilding($this);
                $actualDraftmanCorporateEntityBuilding?->setFinishedAt(new \DateTimeImmutable());

                $this->establishDraftmanCorporateEntity($corporateEntity);
            }
        } else {
            $this->establishDraftmanCorporateEntity($corporateEntity);
        }

        return $this;
    }

    public function removeDraftmanCorporateEntity(CorporateEntity $corporateEntity): static
    {
        $draftmanCorporateEntityBuildings = $corporateEntity->getDraftmanCorporateEntityBuildings();
        foreach ($draftmanCorporateEntityBuildings as $corporateEntityBuilding) {
            if ($corporateEntityBuilding->hasBuilding($this)) {
                $this->removeDraftmanCorporateEntityBuilding($corporateEntityBuilding);

                return $this;
            }
        }

        return $this;
    }

    public function hasDraftmanCorporateEntity(): bool
    {
        return $this->getDraftmanCorporateEntities()->count() > 0;
    }

    public function hasActiveDraftmanCorporateEntity(): bool
    {
        return !is_null($this->getActiveDraftmanCorporateEntity());
    }

    public function getActiveDraftmanCorporateEntityName(): ?string
    {
        return $this->getActiveDraftmanCorporateEntity()?->getName();
    }

    public function getActiveDraftmanCorporateEntityId(): ?int
    {
        return $this->getActiveDraftmanCorporateEntity()?->getId();
    }

    /**
     * @return Collection<int, DraftmanCorporateEntityBuilding>
     */
    public function getDraftmanCorporateEntityBuildings(): Collection
    {
        return $this->draftmanCorporateEntityBuildings;
    }

    public function addDraftmanCorporateEntityBuilding(DraftmanCorporateEntityBuilding $corporateEntityBuilding): static
    {
        if (!$this->draftmanCorporateEntityBuildings->contains($corporateEntityBuilding)) {
            $this->draftmanCorporateEntityBuildings->add($corporateEntityBuilding);
        }

        return $this;
    }

    public function removeDraftmanCorporateEntityBuilding(DraftmanCorporateEntityBuilding $corporateEntityBuilding): static
    {
        $this->draftmanCorporateEntityBuildings->removeElement($corporateEntityBuilding);

        return $this;
    }

    public function getLand(): ?Land
    {
        return $this->land;
    }

    public function setLand(?Land $land): static
    {
        $this->land = $land;

        return $this;
    }

    /**
     * @return Collection<int, Floor>
     */
    public function getFloors(): Collection
    {
        return $this->floors;
    }

    /**
     * @return ArrayCollection<int, Floor>
     */
    public function getOriginalFloors(): ArrayCollection
    {
        $originalFloors = new ArrayCollection();
        foreach ($this->getFloors() as $floor) {
            if ($floor->isOriginal()) {
                $originalFloors->add($floor);
            }
        }

        return $originalFloors;
    }

    /**
     * @return ArrayCollection<int, Floor>
     */
    public function getOriginalExistsFloors(): ArrayCollection
    {
        $originalFloors = new ArrayCollection();
        foreach ($this->getFloors() as $floor) {
            if ($floor->isOriginal() && !is_null($floor->getId())) {
                $originalFloors->add($floor);
            }
        }

        return $originalFloors;
    }

    /**
     * @return ArrayCollection<int, Floor>
     */
    public function getReplyFloors(): ArrayCollection
    {
        $replyFloors = new ArrayCollection();
        foreach ($this->getFloors() as $floor) {
            if (!$floor->isOriginal()) {
                $replyFloors->add($floor);
            }
        }

        return $replyFloors;
    }

    /**
     * @return ArrayCollection<int, Floor>
     */
    public function getReplyExistsFloors(): ArrayCollection
    {
        $replyFloors = new ArrayCollection();
        foreach ($this->getFloors() as $floor) {
            if (!$floor->isOriginal() && !is_null($floor->getId())) {
                $replyFloors->add($floor);
            }
        }

        return $replyFloors;
    }

    public function addFloor(Floor $floor): static
    {
        if (!$this->floors->contains($floor)) {
            $this->floors->add($floor);
            $floor->setBuilding($this);
        }

        return $this;
    }

    public function removeFloor(Floor $floor): static
    {
        if ($this->floors->removeElement($floor)) {
            // set the owning side to null (unless already changed)
            if ($floor->getBuilding() === $this) {
                $floor->setBuilding(null);
            }
        }

        return $this;
    }

    public function hasFloors(): bool
    {
        return $this->getFloorAmount() > 0;
    }

    public function hasOriginalFloors(): bool
    {
        return $this->getOriginalFloors()->count() > 0;
    }

    public function hasReplyFloors(): bool
    {
        return $this->getReplyFloors()->count() > 0;
    }

    public function isBuildingNew(): bool
    {
        return false === $this->hasOriginalFloors();
    }

    //    public function cancel(): static
    //    {
    //        $this->setState(BuildingState::Canceled);
    //
    //        return $this;
    //    }

    public function getLandArea(): int|float
    {
        if (null === $this->getLand()) {
            return 0;
        }

        return $this->getLand()->getLandArea();
    }

    public function getOccupiedArea(): ?float
    {
        // TODO: esto esta mal, debe ser por sumatoria tambien de sus elementos, pues si se derrumba algo el numero no es real
        //        return $this->getLand()?->getOccupiedArea();

        $occupiedArea = 0;
        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            // if ($floor->isGroundFloor()) {
            $occupiedArea += $floor->getTotalArea();
            // }
        }

        return $occupiedArea;
    }

    /*
     * Create the automatic the floors, based on land floors
     */
    public function createFloors(bool $reply = false, ?EntityManagerInterface $entityManager = null): static
    {
        $floor = $this->getLand()?->getFloor();
        $this->createAutomaticFloor('Planta Baja', true, 0, $reply, $entityManager);

        if ($floor > 1) {
            for ($i = 1; $i < $floor; ++$i) {
                $this->createAutomaticFloor('Planta '.$i, false, $i, $reply, $entityManager);
            }
        }

        return $this;
    }

    public function createAutomaticFloor(string $name, bool $isGroundFloor = false, int $position = 0, bool $reply = false, ?EntityManagerInterface $entityManager = null): void
    {
        Floor::createAutomatic(null, $this, $name, $isGroundFloor, $position, $reply, $entityManager);
    }

    public function isNew(): ?bool
    {
        return $this->isNew;
    }

    public function setIsNew(?bool $isNew): static
    {
        $this->isNew = $isNew;

        return $this;
    }

    public function getMaxArea(): ?float
    {
        return (true === $this->isNew) ? $this->getLandArea() : $this->getOccupiedArea();
    }

    public function shortName(): ?string
    {
        if (strlen($this->getName()) > 50) {
            return substr($this->getName(), 0, 50).'...';
        }

        return $this->getName();
    }

    public function getMeasurementData(string $method, ?bool $original = null): float
    {
        if (is_null($original)) {
            $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
            $original = !(bool) $this->hasReply();
        } else {
            $floors = ($original) ? $this->getOriginalFloors() : $this->getReplyFloors();
        }

        $data = 0;
        foreach ($floors as $floor) {
            $callback = [$floor, $method];
            assert(is_callable($callback));
            /** @var int $callbackResult */
            $callbackResult = call_user_func($callback, $original);
            $data += $callbackResult;
        }

        return $data;
    }

    public function getUnassignedArea(?bool $original = null): float
    {
        return $this->getMeasurementData('getUnassignedArea', $original);
    }

    public function getFreeArea(?bool $original = null): float
    {
        return $this->getMeasurementData('getFreeArea', $original);
    }

    public function hasFreeArea(): bool
    {
        return $this->getFreeArea() > 0;
    }

    public function hasUnassignedArea(): bool
    {
        return $this->getUnassignedArea() > 0;
    }

    public function getMaxHeight(?bool $original = null): float
    {
        if (is_null($original)) {
            $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        } else {
            $floors = ($original) ? $this->getOriginalFloors() : $this->getReplyFloors();
        }

        return $this->calculateMaxHeight($floors);
    }

    public function isFullyOccupied(?bool $original = null): bool
    {
        if (true === $this->getLand()?->isBlocked()) {
            return true;
        }

        //        return $this->getTotalArea($original) >= $this->getMaxArea();
        //        return $this->getATP() >= $this->getMaxArea();
        if ((bool) $this->isNew()) {
            return $this->getLand()?->getLandArea() === $this->getATP();
        }

        return $this->getLand()?->getOccupiedArea() === $this->getATP();
    }

    private function getFloorAmount(): int
    {
        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();

        return $floors->count();
    }

    // just for original
    public function hasFloorAndIsNotCompletlyEmptyArea(): bool
    {
        return $this->hasOriginalFloors() && ($this->getUsefulArea() > 0);
    }

    public function getCus(?bool $original = null): float|int
    {
        return $this->getTotalArea($original) / (float) $this->getLandArea();
    }

    public function getCos(?bool $reply = null): string
    {
        if ((bool) $this->isNew() && 0.0 === $this->getLand()?->getOccupiedArea()) {
            $groundFloor = null;
            //            $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
            $floors = $this->filterFloors($reply);

            foreach ($floors as $floor) {
                if ((bool) $floor->isGroundFloor()) {
                    $groundFloor = $floor;
                }
            }

            $occupiedArea = $groundFloor?->getTotalArea() ?? 0;

            if ($groundFloor?->getUnassignedArea() > 0) {
                return '0';
            }

            return number_format($occupiedArea * 100 / $this->getLand()->getLandArea(), 2);
        }

        if (null === $this->getLand()) {
            $landArea = 0;
        } else {
            $landArea = $this->getLand()->getLandArea();
        }
        if (null === $reply) {
            return number_format((float) $this->getLand()?->getOccupiedArea() * 100 / $landArea, 2);
        }

        return number_format($this->getATP($reply) * 100 / $landArea, 2);
    }

    public function canReply(): bool
    {
        if (true === $this->isNew()) {
            return false;
        }

        return !$this->notWallArea() && $this->hasFloorAndIsNotCompletlyEmptyArea() && $this->isFullyOccupied() && false === $this->hasReply();
    }

    public function reply(EntityManagerInterface $entityManager): static
    {
        $this->replySons($entityManager, $this->getOriginalFloors());

        $this->setHasReply(true);
        $this->setState(BuildingState::Design);
        $entityManager->persist($this);

        $entityManager->flush();

        return $this;
    }

    public function allLocalsAreClassified(): bool
    {
        return $this->calculateAllLocalsAreClassified($this->getOriginalFloors());
    }

    /**
     * @return array<int>
     */
    public function getAmountTechnicalStatus(?bool $reply = null): array
    {
        $undefined = 0;
        $critical = 0;
        $bad = 0;
        $regular = 0;
        $good = 0;

        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        foreach ($floors as $floor) {
            //            list($goodState, $regularState, $badState, $crititalState, $undefinedState) = $floor->getAmountTechnicalStatus(!$this->hasReply());
            $buildingAmountTechnicalStatus = $floor->getAmountTechnicalStatus();
            $goodState = $buildingAmountTechnicalStatus['good'];
            $regularState = $buildingAmountTechnicalStatus['regular'];
            $badState = $buildingAmountTechnicalStatus['bad'];
            $crititalState = $buildingAmountTechnicalStatus['critical'];
            $undefinedState = $buildingAmountTechnicalStatus['undefined'];

            $undefined += $undefinedState;
            $critical += $crititalState;
            $bad += $badState;
            $regular += $regularState;
            $good += $goodState;
        }

        return [
            'good' => $good,
            'regular' => $regular,
            'bad' => $bad,
            'critical' => $critical,
            'undefined' => $undefined,
        ];
    }

    /**
     * @return array<float>
     */
    public function getAmountMeterTechnicalStatus(?bool $reply = null): array
    {
        $undefined = 0;
        $critical = 0;
        $bad = 0;
        $regular = 0;
        $good = 0;

        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        foreach ($floors as $floor) {
            $buildingAmountMeterTechnicalStatus = $floor->getAmountMeterTechnicalStatus();
            $goodState = $buildingAmountMeterTechnicalStatus['good'];
            $regularState = $buildingAmountMeterTechnicalStatus['regular'];
            $badState = $buildingAmountMeterTechnicalStatus['bad'];
            $crititalState = $buildingAmountMeterTechnicalStatus['critical'];
            $undefinedState = $buildingAmountMeterTechnicalStatus['undefined'];

            $undefined += $undefinedState;
            $critical += $crititalState;
            $bad += $badState;
            $regular += $regularState;
            $good += $goodState;
        }

        return [
            'good' => $good,
            'regular' => $regular,
            'bad' => $bad,
            'critical' => $critical,
            'undefined' => $undefined,
        ];
    }

    public function hasOriginalLocals(): bool
    {
        // TODO: esta correcto pero se debe poner de otra manera
        /** @var Floor $floor */
        foreach ($this->getOriginalFloors() as $floor) {
            if (!$floor->hasOriginalLocals()) {
                return false;
            }
        }

        return true;
    }

    public function getProjectCurrency(): ?string
    {
        return $this->getProject()?->getCurrency()?->getCode();
    }

    public function getTotalApprovedValueFormated(): string
    {
        return number_format((float) $this->getTotalApprovedValue() / 100, 2).' '.$this->getProjectCurrency();
    }

    public function getTotalEstimatedValueFormated(): string
    {
        return number_format((float) $this->getTotalEstimatedValue() / 100, 2).' '.$this->getProjectCurrency();
    }

    public function hasErrors(?bool $original = null): bool
    {
        if (true === $original) {
            foreach ($this->getOriginalFloors() as $floor) {
                if ($floor->hasErrors()) {
                    return true;
                }
            }
        } else {
            foreach ($this->getReplyFloors() as $floor) {
                if ($floor->hasErrors()) {
                    return true;
                }
            }
        }

        if (null !== $original) {
            $notOriginal = !$original;
        } else {
            $notOriginal = null;
        }

        return $this->notWallArea()
            || (false === $this->hasOriginalLocals())
            || (false === $this->allLocalsAreClassified())
            || (false === $this->isFullyOccupied($original)
            || (false === $this->correctATPInFloors($notOriginal)));
    }

    public function getPopulation(): ?int
    {
        return $this->population;
    }

    public function setPopulation(?int $population): static
    {
        $this->population = $population;

        return $this;
    }

    public function getConstructionAssembly(): int
    {
        if (null === $this->constructionAssembly) {
            return 0;
        }

        return $this->constructionAssembly;
    }

    public function setConstructionAssembly(?int $constructionAssembly): static
    {
        $this->constructionAssembly = $constructionAssembly;

        return $this;
    }

    public function getConstructionAssemblyComment(): ?string
    {
        return $this->constructionAssemblyComment;
    }

    public function setConstructionAssemblyComment(?string $constructionAssemblyComment): static
    {
        $this->constructionAssemblyComment = $constructionAssemblyComment;

        return $this;
    }

    /**
     * @return Collection<int, LandNetworkConnection>
     */
    public function getLandNetworkConnections(): Collection
    {
        return $this->landNetworkConnections;
    }

    public function addLandNetworkConnection(LandNetworkConnection $landNetworkConnection): static
    {
        if (!$this->landNetworkConnections->contains($landNetworkConnection)) {
            $this->landNetworkConnections->add($landNetworkConnection);
            $landNetworkConnection->setBuilding($this);
        }

        return $this;
    }

    public function removeLandNetworkConnection(LandNetworkConnection $landNetworkConnection): static
    {
        if ($this->landNetworkConnections->removeElement($landNetworkConnection)) {
            // set the owning side to null (unless already changed)
            if ($landNetworkConnection->getBuilding() === $this) {
                $landNetworkConnection->setBuilding(null);
            }
        }

        return $this;
    }

    public function hasReply(): ?bool
    {
        return $this->hasReply;
    }

    public function setHasReply(bool $hasReply): static
    {
        $this->hasReply = $hasReply;

        return $this;
    }

    /**
     * @param Collection<int, Floor> $items
     */
    private function replySons(EntityManagerInterface $entityManager, Collection $items): void
    {
        foreach ($items as $item) {
            $item->reply($entityManager);
        }
    }

    public function getLocalsAmount(?bool $reply = null): int
    {
        $locals = 0;

        //        $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $locals += $floor->getLocalsAmount();
        }

        return $locals;
    }

    public function getUsefullAreaLocalsAmount(?bool $reply = null): int
    {
        $locals = 0;

        //        $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $locals += $floor->getUsefullAreaLocalsAmount();
        }

        return $locals;
    }

    public function getUsefullAreasAmount(?bool $reply = null): int
    {
        $locals = 0;

        //        $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $locals += $floor->getUsefullAreasAmount();
        }

        return $locals;
    }

    public function getWallAreaLocalsAmount(?bool $reply = null): int
    {
        $locals = 0;

        //        $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $locals += $floor->getWallAreaLocalsAmount();
        }

        return $locals;
    }

    public function getAmountMeters(?bool $reply = null): ?float
    {
        $total = 0;
        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $total += (float) $floor->getAmountMeters();
        }

        return $total;
    }

    public function getFloorsAmount(?bool $reply = null): int
    {
        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);
        // dump($floors);

        return $floors->count();
    }

    public function getSubsystemsAmount(?bool $reply = null): int
    {
        $subsystems = 0;
        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $subsystems += $floor->getSubSystemAmount();
        }

        return $subsystems;
    }

    /**
     * @return Collection<int, UrbanizationEstimate>
     */
    public function getUrbanizationEstimates(): Collection
    {
        return $this->urbanizationEstimates;
    }

    public function addUrbanizationEstimate(UrbanizationEstimate $urbanizationEstimate): static
    {
        if (!$this->urbanizationEstimates->contains($urbanizationEstimate)) {
            $this->urbanizationEstimates->add($urbanizationEstimate);
            $urbanizationEstimate->setBuilding($this);
        }

        return $this;
    }

    public function removeUrbanizationEstimate(UrbanizationEstimate $urbanizationEstimate): static
    {
        if ($this->urbanizationEstimates->removeElement($urbanizationEstimate)) {
            // set the owning side to null (unless already changed)
            if ($urbanizationEstimate->getBuilding() === $this) {
                $urbanizationEstimate->setBuilding(null);
            }
        }

        return $this;
    }

    public function getUrbanizationEstimateTotalPrice(): float
    {
        $price = 0;
        foreach ($this->urbanizationEstimates as $urbanizationEstimate) {
            $price += $urbanizationEstimate->getTotalPrice();
        }

        return $price;
    }

    /**
     * @return Collection<int, ProjectTechnicalPreparationEstimate>
     */
    public function getProjectTechnicalPreparationEstimates(): Collection
    {
        return $this->projectTechnicalPreparationEstimates;
    }

    public function addProjectTechnicalPreparationEstimate(ProjectTechnicalPreparationEstimate $projectTechnicalPreparationEstimate): static
    {
        if (!$this->projectTechnicalPreparationEstimates->contains($projectTechnicalPreparationEstimate)) {
            $this->projectTechnicalPreparationEstimates->add($projectTechnicalPreparationEstimate);
            $projectTechnicalPreparationEstimate->setBuilding($this);
        }

        return $this;
    }

    public function removeProjectTechnicalPreparationEstimate(ProjectTechnicalPreparationEstimate $projectTechnicalPreparationEstimate): static
    {
        if ($this->projectTechnicalPreparationEstimates->removeElement($projectTechnicalPreparationEstimate)) {
            // set the owning side to null (unless already changed)
            if ($projectTechnicalPreparationEstimate->getBuilding() === $this) {
                $projectTechnicalPreparationEstimate->setBuilding(null);
            }
        }

        return $this;
    }

    public function getProjectTechnicalPreparationEstimateTotalPrice(): float
    {
        $price = 0;
        foreach ($this->projectTechnicalPreparationEstimates as $projectTechnicalPreparationEstimate) {
            $price += $projectTechnicalPreparationEstimate->getTotalPrice();
        }

        return $price;
    }

    /**
     * @return Collection<int, JustValueEstimate>
     */
    public function getJustValueEstimates(): Collection
    {
        return $this->justValueEstimates;
    }

    public function addJustValueEstimate(JustValueEstimate $justValueEstimate): static
    {
        if (!$this->justValueEstimates->contains($justValueEstimate)) {
            $this->justValueEstimates->add($justValueEstimate);
            $justValueEstimate->setBuilding($this);
        }

        return $this;
    }

    public function removeJustValueEstimate(JustValueEstimate $justValueEstimate): static
    {
        if ($this->justValueEstimates->removeElement($justValueEstimate)) {
            // set the owning side to null (unless already changed)
            if ($justValueEstimate->getBuilding() === $this) {
                $justValueEstimate->setBuilding(null);
            }
        }

        return $this;
    }

    public function getJustValueEstimateTotalPrice(): float
    {
        $price = 0;
        foreach ($this->justValueEstimates as $justValueEstimate) {
            $price += $justValueEstimate->getTotalPrice();
        }

        return $price;
    }

    public function getConstructivePrice(?bool $reply = null): int|float
    {
        if (0 === $this->getFloorsAmount()) {
            return 0;
        }

        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        $price = 0;
        /** @var Floor $floor */
        foreach ($floors as $floor) {
            $price += $floor->getPrice();
        }

        return $price;
    }

    /**
     * @return Collection<int, BuildingSeparateConcept>
     */
    public function getBuildingSeparateConcepts(): Collection
    {
        return $this->buildingSeparateConcepts;
    }

    public function addBuildingSeparateConcept(BuildingSeparateConcept $buildingSeparateConcept): static
    {
        if (!$this->buildingSeparateConcepts->contains($buildingSeparateConcept)) {
            $this->buildingSeparateConcepts->add($buildingSeparateConcept);
            $buildingSeparateConcept->setBuilding($this);
        }

        return $this;
    }

    public function removeBuildingSeparateConcept(BuildingSeparateConcept $buildingSeparateConcept): static
    {
        if ($this->buildingSeparateConcepts->removeElement($buildingSeparateConcept)) {
            // set the owning side to null (unless already changed)
            if ($buildingSeparateConcept->getBuilding() === $this) {
                $buildingSeparateConcept->setBuilding(null);
            }
        }

        return $this;
    }

    public function getRangePrice(): int|float
    {
        return $this->getEstimatedConstructionAndNetworkConnection() + $this->getEstimatedUrbanizationAndNetworkConnection() + $this->getProjectTechnicalPreparationEstimateTotalPrice();
    }

    public function getEstimatedConstructionAndNetworkConnection(): float|int
    {
        $priceLandNetworkConnection = 0;
        foreach ($this->getLandNetworkConnections() as $landNetworkConnection) {
            if (NetworkConnectionType::Inside === $landNetworkConnection->getType()) {
                $priceLandNetworkConnection += $landNetworkConnection->getTotalPrice();
            }
        }

        return $this->getConstructivePrice() + $priceLandNetworkConnection;
    }

    public function getEstimatedUrbanizationAndNetworkConnection(): float|int
    {
        $priceLandNetworkConnection = 0;
        foreach ($this->getLandNetworkConnections() as $landNetworkConnection) {
            if (NetworkConnectionType::Outside === $landNetworkConnection->getType()) {
                $priceLandNetworkConnection += $landNetworkConnection->getTotalPrice();
            }
        }

        return $this->getUrbanizationEstimateTotalPrice() + $priceLandNetworkConnection;
    }

    public function getPrice(): float
    {
        return (float) $this->getRangePrice() + (float) $this->getEstimatedValueEquipment() + (int) $this->getEstimatedValueOther();
    }

    public function getRegisterAt(): ?\DateTimeImmutable
    {
        return $this->registerAt;
    }

    public function setRegisterAt(?\DateTimeImmutable $registerAt): static
    {
        $this->registerAt = $registerAt;

        return $this;
    }

    public function getDiagnosisAt(): ?\DateTimeImmutable
    {
        return $this->diagnosisAt;
    }

    public function setDiagnosisAt(?\DateTimeImmutable $diagnosisAt): static
    {
        $this->diagnosisAt = $diagnosisAt;

        return $this;
    }

    public function getDesignAt(): ?\DateTimeImmutable
    {
        return $this->designAt;
    }

    public function setDesignAt(?\DateTimeImmutable $designAt): static
    {
        $this->designAt = $designAt;

        return $this;
    }

    public function getRevisionDraftsmanAt(): ?\DateTimeImmutable
    {
        return $this->revisionDraftsmanAt;
    }

    public function setRevisionDraftsmanAt(?\DateTimeImmutable $revisionDraftsmanAt): static
    {
        $this->revisionDraftsmanAt = $revisionDraftsmanAt;

        return $this;
    }

    public function getRevisedDraftsmanAt(): ?\DateTimeImmutable
    {
        return $this->revisedDraftsmanAt;
    }

    public function setRevisedDraftsmanAt(?\DateTimeImmutable $revisedDraftsmanAt): static
    {
        $this->revisedDraftsmanAt = $revisedDraftsmanAt;

        return $this;
    }

    public function getRevisionInvestmenAt(): ?\DateTimeImmutable
    {
        return $this->revisionInvestmenAt;
    }

    public function setRevisionInvestmenAt(?\DateTimeImmutable $revisionInvestmenAt): static
    {
        $this->revisionInvestmenAt = $revisionInvestmenAt;

        return $this;
    }

    public function getRevisedInvestmenAt(): ?\DateTimeImmutable
    {
        return $this->revisedInvestmenAt;
    }

    public function setRevisedInvestmenAt(?\DateTimeImmutable $revisedInvestmenAt): static
    {
        $this->revisedInvestmenAt = $revisedInvestmenAt;

        return $this;
    }

    public function getRevisionDirectorAt(): ?\DateTimeImmutable
    {
        return $this->revisionDirectorAt;
    }

    public function setRevisionDirectorAt(?\DateTimeImmutable $revisionDirectorAt): static
    {
        $this->revisionDirectorAt = $revisionDirectorAt;

        return $this;
    }

    public function getRevisedDirectorAt(): ?\DateTimeImmutable
    {
        return $this->revisedDirectorAt;
    }

    public function setRevisedDirectorAt(?\DateTimeImmutable $revisedDirectorAt): static
    {
        $this->revisedDirectorAt = $revisedDirectorAt;

        return $this;
    }

    public function getCoefficient(): float
    {
        return $this->coefficient;
    }

    public function setCoefficient(float $coefficient): static
    {
        $this->coefficient = $coefficient;

        return $this;
    }

    public function hasBuildingRevisions(): bool
    {
        return $this->getBuildingRevisions()->count() > 0;
    }

    /**
     * @return Collection<int, BuildingRevision>
     */
    public function getBuildingRevisions(): Collection
    {
        return $this->buildingRevisions;
    }

    public function addBuildingRevision(BuildingRevision $buildingRevision): static
    {
        if (!$this->buildingRevisions->contains($buildingRevision)) {
            $this->buildingRevisions->add($buildingRevision);
            $buildingRevision->setBuilding($this);
        }

        return $this;
    }

    public function removeBuildingRevision(BuildingRevision $buildingRevision): static
    {
        if ($this->buildingRevisions->removeElement($buildingRevision)) {
            // set the owning side to null (unless already changed)
            if ($buildingRevision->getBuilding() === $this) {
                $buildingRevision->setBuilding(null);
            }
        }

        return $this;
    }

    public function getConstructionRealValue(): int
    {
        if (null === $this->constructionRealValue) {
            return 0;
        }

        return $this->constructionRealValue;
    }

    public function setConstructionRealValue(?int $constructionRealValue): static
    {
        $this->constructionRealValue = $constructionRealValue;

        return $this;
    }

    public function getConstructionRealValueComment(): ?string
    {
        return $this->constructionRealValueComment;
    }

    public function setConstructionRealValueComment(?string $constructionRealValueComment): static
    {
        $this->constructionRealValueComment = $constructionRealValueComment;

        return $this;
    }

    public function getEstimatedAdjustValue(): float
    {
        return $this->getRangePrice() * $this->getCoefficient();
    }

    public function getActivity(): ?ConstructiveAction
    {
        return $this->activity;
    }

    public function setActivity(?ConstructiveAction $activity): static
    {
        $this->activity = $activity;

        return $this;
    }

    /**
     * @return array<mixed>
     */
    public function getObjects(): array
    {
        return $this->objects;
    }

    /**
     * @param array<mixed> $objects
     *
     * @return $this
     */
    public function setObjects(array $objects): static
    {
        $this->objects = $objects;

        return $this;
    }

    public function addObject(string $object): static
    {
        $this->objects[] = $object;

        return $this;
    }

    public function getIte(): float
    {
        return $this->getRangePrice() / $this->getTotalArea();
    }

    public function getDetailCoefficient(): float
    {
        if (0.0 === $this->getEstimatedAdjustValue() || 0 === $this->getConstructionAssembly()) {
            return 0;
        }

        return $this->getConstructionAssembly() / $this->getEstimatedAdjustValue();
    }

    public function getDetailIte(): float
    {
        if (0 === $this->getConstructionAssembly() || 0.0 === $this->getTotalArea()) {
            return 0;
        }

        return $this->getConstructionAssembly() / 100 / $this->getTotalArea();
    }

    public function getRealCoefficient(): float
    {
        if (0.0 === $this->getEstimatedAdjustValue() || 0 === $this->getConstructionRealValue()) {
            return 0;
        }

        return $this->getConstructionRealValue() / $this->getEstimatedAdjustValue();
    }

    public function getRealIte(): float
    {
        if (0 === $this->getConstructionRealValue() || 0.0 === $this->getTotalArea()) {
            return 0;
        }

        return $this->getConstructionRealValue() / 100 / $this->getTotalArea();
    }

    public function getConstructiveSystem(?bool $reply = null): string
    {
        $constructiveSystems = [];
        //        $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        $floors = $this->filterFloors($reply);

        if (0 === count($floors)) {
            return '';
        }

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            if (!in_array($floor->getConstructiveSystem(), $constructiveSystems, true)) {
                $constructiveSystems[] = $floor->getConstructiveSystem();
            }
        }

        if (count($constructiveSystems) > 1) {
            return 'Mixto';
        }

        return $constructiveSystems[0];
    }

    public function establishConstructorCorporateEntity(CorporateEntity $corporateEntity): void
    {
        $constructorCorporateEntityBuilding = new ConstructorCorporateEntityBuilding();
        $constructorCorporateEntityBuilding->setBuilding($this);
        $constructorCorporateEntityBuilding->setCorporateEntity($corporateEntity);

        $this->addConstructorCorporateEntityBuilding($constructorCorporateEntityBuilding);
    }

    public function establishDraftmanCorporateEntity(CorporateEntity $corporateEntity): void
    {
        $draftmanCorporateEntityBuilding = new DraftmanCorporateEntityBuilding();
        $draftmanCorporateEntityBuilding->setBuilding($this);
        $draftmanCorporateEntityBuilding->setCorporateEntity($corporateEntity);

        $this->addDraftmanCorporateEntityBuilding($draftmanCorporateEntityBuilding);
    }

    public function getATP(?bool $reply = null): float
    {
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            if ($floor->isGroundFloor()) {
                return $floor->getTotalArea();
            }
        }

        return 0;
    }

    public function getGroundFloor(?bool $reply = null): ?Floor
    {
        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            if ($floor->isGroundFloor()) {
                return $floor;
            }
        }

        return null;
    }

    public function isLocal(): bool
    {
        return false;
    }

    public function isSubSystem(): bool
    {
        return false;
    }

    public function isFloor(): bool
    {
        return false;
    }

    public function getTechnicalStatus(?bool $reply = null): string
    {
        $technicalStatus = 0;
        $amountFloor = 0;
        $amountNetworkConecction = 0;

        $floors = $this->filterFloors($reply);

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            ++$amountFloor;
            $value = $floor->getTechnicalStatusNumber();
            $technicalStatus += (int) TechnicalStatus::tryFrom((string) $value)?->value;
        }

        foreach ($this->landNetworkConnections as $networkConnections) {
            ++$amountNetworkConecction;
            $value = $networkConnections->getTechnicalStatus()->value;
            $technicalStatus += (int) $value;
        }

        $amountElements = $amountFloor + $amountNetworkConecction;
        if (0 === $amountElements) {
            $status = floor($technicalStatus);
        } else {
            $status = floor($technicalStatus / $amountElements);
        }

        return TechnicalStatus::getLabelFrom((string) $status);
    }

    public function correctATPInFloors(?bool $reply = null): bool
    {
        if (null === $reply) {
            $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
            $groundFloor = $this->getGroundFloor();
        } else {
            $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
            $groundFloor = $this->getGroundFloor($reply);
        }

        /** @var Floor $floor */
        foreach ($floors as $floor) {
            if (!$floor->isGroundFloor()) {
                if ($floor?->getTotalArea() > $groundFloor?->getTotalArea()) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return ArrayCollection<int, Floor>
     */
    private function filterFloors(?bool $reply): ArrayCollection
    {
        if (null === $reply) {
            $floors = (false === $this->hasReply()) ? $this->getOriginalFloors() : $this->getReplyFloors();
        } else {
            $floors = (false === $reply) ? $this->getOriginalFloors() : $this->getReplyFloors();
        }

        return $floors;
    }
}
