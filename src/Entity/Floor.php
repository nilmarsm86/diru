<?php

namespace App\Entity;

use App\Entity\Enums\SubsystemFunctionalClassification;
use App\Entity\Enums\TechnicalStatus;
use App\Entity\Interfaces\MeasurementDataInterface;
use App\Entity\Traits\MeasurementDataTrait;
use App\Entity\Traits\NameToStringTrait;
use App\Entity\Traits\StructureStateTrait;
use App\Repository\FloorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints as DoctrineAssert;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FloorRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[DoctrineAssert\UniqueEntity(fields: ['name', 'building', 'hasReply'], message: 'Ya existe en la obra una planta con este nombre.', errorPath: 'name')]
#[DoctrineAssert\UniqueEntity(fields: ['position', 'building', 'hasReply'], message: 'Ya existe en la obra una planta en esa posición.', errorPath: 'position')]
class Floor implements MeasurementDataInterface
{
    use NameToStringTrait;
    use MeasurementDataTrait;
    use StructureStateTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var Collection<int, SubSystem>
     */
    #[ORM\OneToMany(targetEntity: SubSystem::class, mappedBy: 'floor', cascade: ['persist', 'remove'])]
    #[Assert\Valid]
    private Collection $subSystems;

    #[ORM\ManyToOne(inversedBy: 'floors')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\Valid]
    private ?Building $building = null;

    #[ORM\Column]
    private bool $groundFloor = false;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Establezca la posición de la planta.')]
    private ?int $position = null;

    public function __construct()
    {
        $this->subSystems = new ArrayCollection();
        $this->groundFloor = false;
        $this->position = 0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<int, SubSystem>
     */
    public function getSubSystems(): Collection
    {
        return $this->subSystems;
    }

    /**
     * @return ArrayCollection<int, SubSystem>
     */
    public function getOriginalSubsystems(): ArrayCollection
    {
        return $this->getItemsFilter($this->getSubSystems(), true);
    }

    /**
     * @return ArrayCollection<int, SubSystem>
     */
    public function getReplySubsystems(): ArrayCollection
    {
        return $this->getItemsFilter($this->getSubSystems(), false);
    }

    public function addSubSystem(SubSystem $subSystem): static
    {
        if (!$this->subSystems->contains($subSystem)) {
            $this->subSystems->add($subSystem);
            $subSystem->setFloor($this);
        }

        return $this;
    }

    public function removeSubSystem(SubSystem $subSystem): static
    {
        if ($this->subSystems->removeElement($subSystem)) {
            // set the owning side to null (unless already changed)
            if ($subSystem->getFloor() === $this) {
                $subSystem->setFloor(null);
            }
        }

        return $this;
    }

    public function hasSubSystems(): bool
    {
        return $this->getSubSystemAmount() > 0;
    }

    public function hasOriginalSubSystems(): bool
    {
        return $this->getOriginalSubsystems()->count() > 0;
    }

    public function hasReplySubSystems(): bool
    {
        return $this->getReplySubsystems()->count() > 0;
    }

    public function getMeasurementData(string $method, ?bool $original = null): float
    {
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        $data = 0;
        foreach ($subsystems as $subsystem) {
            $callback = [$subsystem, $method];
            assert(is_callable($callback));
            /** @var int $callbackResult */
            $callbackResult = call_user_func($callback, $this->isOriginal());
            $data += $callbackResult;
        }

        return $data;
    }

    private function unassignedOrFreeArea(): float|int
    {
        if (is_null($this->getBuilding())) {
            return 1;
        }

        $isNew = (bool) $this->getBuilding()->isNew();
        $landArea = (float) $this->getBuilding()->getLandArea();
        $occupiedArea = (float) $this->getBuilding()->getOccupiedArea();
        $landOccupiedArea = (float) $this->getBuilding()->getLand()?->getOccupiedArea();

        if ($this->getTotalArea() > $occupiedArea) {
            return $landArea - $this->getTotalArea();
        }

        $groundFloorTotalArea = $this->getBuilding()->getGroundFloor()?->getTotalArea() ?? 0;

        //        if ($groundFloorTotalArea > $occupiedArea) {
        //            if ($this->isGroundFloor()) {
        //                return $landArea - $this->getTotalArea();
        //            }
        //
        //            return $groundFloorTotalArea - $this->getTotalArea();
        //        }
        //
        //        //        return (($isNew) ? $landArea : $occupiedArea) - $this->getTotalArea();
        if ($this->isGroundFloor()) {
            $result = (($isNew) ? $landArea : ($this->getBuilding()->getLand()?->getOccupiedArea() ?? 0)) - $this->getTotalArea();
            if ($result < 0) {
                return 0;
            }

            return $result;
        }

        if ((bool) $this->building?->hasReply()) {
            //            $result = (($isNew) ? $groundFloorTotalArea : $groundFloorTotalArea) - $this->getTotalArea();
            $result = $groundFloorTotalArea - $this->getTotalArea();
            if ($result < 0) {
                return 0;
            }

            return $result;
        }
        $result = (($isNew) ? $groundFloorTotalArea : $landOccupiedArea) - $this->getTotalArea();
        if ($result < 0) {
            return 0;
        }

        return $result;

        //        return (($isNew) ? ($landArea) : ($this->getBuilding()->getLand()?->getOccupiedArea() ?? 0)) - $this->getTotalArea();
    }

    public function getUnassignedArea(?bool $original = null): float
    {
        if (true === $this->getBuilding()?->getLand()?->isBlocked()) {
            if ($this->isGroundFloor()) {
                return 0;
            }

            //            return $this->unassignedOrFreeArea();
        }

        return $this->unassignedOrFreeArea();
    }

    public function getFreeArea(?bool $original = null): float
    {
        if (false === $this->getBuilding()?->getLand()?->isBlocked()) {
            return 0;
        }

        if ($this->getUnassignedArea($original) > 0) {
            return 0;
        }

        return $this->unassignedOrFreeArea();
    }

    public function getMaxHeight(?bool $original = null): float
    {
        $subSystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        return $this->calculateMaxHeight($subSystems);
    }

    public function getBuilding(): ?Building
    {
        return $this->building;
    }

    public function setBuilding(?Building $building): static
    {
        $this->building = $building;

        return $this;
    }

    public function isGroundFloor(): bool
    {
        return $this->groundFloor;
    }

    public function setGroundFloor(bool $groundFloor): static
    {
        $this->groundFloor = $groundFloor;

        return $this;
    }

    public function isFullyOccupied(?bool $original = null): bool
    {
        //        if (true === $this->building?->isFullyOccupied($original)) {
        //            return true;
        //        }

        //        if ($this->isGroundFloor()) {
        //
        //            return $this->getTotalArea() >= $this->getBuilding()?->getMaxArea();
        //        }
        //        $groundFloorTotalArea = $this->getBuilding()?->getGroundFloor()?->getTotalArea() ?? 0;
        //
        //        return $this->getTotalArea() >= $groundFloorTotalArea;

        if ($this->isReplica() || $this->isNewInReply()) {
            return $this->getBuilding()?->getLand()?->getLandArea() === $this->getTotalArea();
        }

        if (0 === (int) $this->getUnassignedArea($original) && $this->getFreeArea($original) >= 0) {
            return true;
        }

        return $this->getBuilding()?->getLand()?->getOccupiedArea() === $this->getTotalArea();
    }

    public function getSubSystemAmount(): int
    {
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        return $subsystems->count();
    }

    public function hasSubSystemAndIsNotCompletlyEmptyArea(): bool
    {
        if ($this->isOriginal()) {
            return $this->hasOriginalSubSystems() && ($this->getUsefulArea() > 0);
        }

        return $this->hasReplySubSystems() && ($this->getUsefulArea() > 0);
    }

    public function reply(EntityManagerInterface $entityManager): static
    {
        $replica = clone $this;
        $replica->setOriginal($this);
        $replica->setName($replica->getName().' (R)');
        $replica->setHasReply(false);
        $replica->replica();

        $entityManager->persist($replica);

        $this->replySons($entityManager, $this->getOriginalSubsystems(), $replica);

        $this->setHasReply(true);
        $this->existingReplicated();
        $entityManager->persist($this);

        return $replica;
    }

    public function hasVariableHeights(): bool
    {
        $totalHeight = $this->getMeasurementData('getMaxHeight');

        return ($totalHeight % $this->getSubSystemAmount()) > 0;
    }

    public function allLocalsAreClassified(): bool
    {
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        return $this->calculateAllLocalsAreClassified($subsystems);
    }

    public function allLocalsHasConstructiveAction(): bool
    {
        if ($this->isNewInReply() || $this->isReplica()) {
            $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

            return $this->calculateAllLocalsHasConstructiveAction($subsystems);
        }

        return true;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /**
     * @return array<int>
     */
    public function getAmountTechnicalStatus(): array
    {
        $undefined = 0;
        $critical = 0;
        $bad = 0;
        $regular = 0;
        $good = 0;

        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        foreach ($subsystems as $subsystem) {
            $subsystemAmountTechnicalStatus = $subsystem->getAmountTechnicalStatus();

            $undefined += $subsystemAmountTechnicalStatus['undefined'];
            $critical += $subsystemAmountTechnicalStatus['critical'];
            $bad += $subsystemAmountTechnicalStatus['bad'];
            $regular += $subsystemAmountTechnicalStatus['regular'];
            $good += $subsystemAmountTechnicalStatus['good'];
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
    public function getAmountMeterTechnicalStatus(): array
    {
        $undefined = 0;
        $critical = 0;
        $bad = 0;
        $regular = 0;
        $good = 0;

        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        foreach ($subsystems as $subsystem) {
            $subsystemAmountMeterTechnicalStatus = $subsystem->getAmountMeterTechnicalStatus();

            $undefined += $subsystemAmountMeterTechnicalStatus['undefined'];
            $critical += $subsystemAmountMeterTechnicalStatus['critical'];
            $bad += $subsystemAmountMeterTechnicalStatus['bad'];
            $regular += $subsystemAmountMeterTechnicalStatus['regular'];
            $good += $subsystemAmountMeterTechnicalStatus['good'];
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
     * @return array<int>
     */
    public function getAmountByClassification(): array
    {
        $undefined = 0;
        $residential = 0;
        $local = 0;
        $city = 0;
        $enterprise = 0;

        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        foreach ($subsystems as $subsystem) {
            match ($subsystem->getSubsystemTypeSubsystemSubType()?->getSubsystemType()?->getClassification()) {
                SubsystemFunctionalClassification::Residential => $residential++,
                SubsystemFunctionalClassification::Local => $local++,
                SubsystemFunctionalClassification::City => $city++,
                SubsystemFunctionalClassification::Enterprise => $enterprise++,
                default => $undefined++,
            };
        }

        return [
            'residential' => $residential,
            'local' => $local,
            'city' => $city,
            'enterprise' => $enterprise,
            'undefined' => $undefined,
        ];
    }

    public function hasOriginalLocals(): bool
    {
        if (0 === $this->getSubSystemAmount()) {
            return false;
        }

        /** @var SubSystem $subSystem */
        foreach ($this->getOriginalSubsystems() as $subSystem) {
            if (!$subSystem->hasOriginalLocals()) {
                return false;
            }
        }

        return true;
    }

    public function hasReplyLocals(): bool
    {
        if (0 === $this->getSubSystemAmount()) {
            return false;
        }

        /** @var SubSystem $subSystem */
        foreach ($this->getReplySubsystems() as $subSystem) {
            if (!$subSystem->hasReplyLocals()) {
                return false;
            }
        }

        return true;
    }

    public static function createAutomatic(?Floor $floor, Building $building, string $name, bool $isGroundFloor = false, int $position = 0, bool $reply = false, ?EntityManagerInterface $entityManager = null): self
    {
        if (is_null($floor)) {
            $floor = new Floor();
            $floor->setPosition($position);
            $floor->setName($name);
            $floor->setGroundFloor($isGroundFloor);
        }
        $building->addFloor($floor);
        true === $floor->inNewBuilding() ? $floor->recent() : $floor->existingWithoutReplicating();
        if ($reply) {
            $floor->setHasReply(false);
            $floor->recent();
        } else {
            (true === $floor->inNewBuilding()) ? $floor->recent() : $floor->existingWithoutReplicating();
        }
        $floor->createAutomaticSubsystem($reply, $entityManager);

        return $floor;
    }

    public function createAutomaticSubsystem(bool $reply = false, ?EntityManagerInterface $entityManager = null): void
    {
        if (is_null($this->getId())) {// TODO: no se pq hice esto
            SubSystem::createAutomatic(null, $this, 'Subsistema', $reply, $entityManager);
        }
    }

    public function inNewBuilding(): ?bool
    {
        if (is_null($this->getBuilding())) {
            return true;
        }

        return $this->getBuilding()->isNew();
    }

    public function hasErrors(): bool
    {
        if ($this->notWallArea()) {
            return true;
        }

        if (!$this->allLocalsAreClassified()) {
            return true;
        }

        //        $share = (true === $this->notWallArea()) || (false === $this->allLocalsAreClassified()) || (false === $this->isFullyOccupied());
        if ($this->isOriginal()) {
            if (!$this->isFullyOccupied()) {
                return true;
            }
            //            return $share || false === $this->hasOriginalLocals();
            if (!$this->hasOriginalLocals()) {
                return true;
            }
        } else {
            if (!$this->hasReplyLocals()) {
                return true;
            }
        }

        //        return $share || false === $this->hasReplyLocals() || false === $this->allLocalsHasConstructiveAction();

        if (!$this->allLocalsHasConstructiveAction()) {
            // dump('allLocalsHasConstructiveAction');

            return true;
        }

        return false;
    }

    public function hasFreeArea(): bool
    {
        return $this->getFreeArea() > 0;
    }

    public function hasUnassignedArea(): bool
    {
        return $this->getUnassignedArea() > 0;
    }

    public function isNewInReply(): bool
    {
        return (false === $this->hasReply()) && is_null($this->getOriginal());
    }

    public function hasChangesFromOriginal(): bool
    {
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            if ($subsystem->hasChangesFromOriginal()) {
                return true;
            }
        }

        return false;
    }

    public function hasBackgroundColorOfChange(): bool
    {
        return $this->isNewStructure() || $this->hasChangesFromOriginal();
    }

    public function hasRemoveConstructiveAction(): bool
    {
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            if (!$subsystem->hasRemoveConstructiveAction()) {
                return false;
            }
        }

        return true;
    }

    public function getLocalsAmount(): int
    {
        $locals = 0;
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            $locals += $subsystem->getLocalsAmount();
        }

        return $locals;
    }

    public function getUsefullAreaLocalsAmount(): int
    {
        $locals = 0;
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            $locals += $subsystem->getUsefullAreaLocalsAmount();
        }

        return $locals;
    }

    public function getUsefullAreasAmount(): int
    {
        $locals = 0;
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            $locals += $subsystem->getUsefullAreasAmount();
        }

        return $locals;
    }

    public function getWallAreaLocalsAmount(): int
    {
        $locals = 0;
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            $locals += $subsystem->getWallAreaLocalsAmount();
        }

        return $locals;
    }

    public function getAmountMeters(): ?float
    {
        $total = 0;
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();
        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            $total += (float) $subsystem->getAmountMeters();
        }

        return $total;
    }

    public function getPrice(): int|float
    {
        if (0 === $this->getSubSystemAmount()) {
            return 0;
        }

        $subSystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        $price = 0;
        /** @var SubSystem $subSystem */
        foreach ($subSystems as $subSystem) {
            $price += $subSystem->getPrice();
        }

        return $price;
    }

    public function getCurrency(): ?string
    {
        return $this->getBuilding()?->getProjectCurrency();
    }

    public function getConstructiveSystem(): string
    {
        $constructiveSystems = [];
        $subsystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subsystem */
        foreach ($subsystems as $subsystem) {
            if (!in_array($subsystem->getConstructiveSystem(), $constructiveSystems, true)) {
                $constructiveSystems[] = $subsystem->getConstructiveSystem();
            }
        }

        if (count($constructiveSystems) > 1) {
            return 'Mixto';
        }

        return $constructiveSystems[0];
    }

    public function isDiagnostic(bool $reply): bool
    {
        if (0 === $this->getSubSystemAmount()) {
            return true;
        }

        $subSystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subSystem */
        foreach ($subSystems as $subSystem) {
            if (false === $subSystem->isDiagnostic($reply)) {
                return false;
            }
        }

        return true;
    }

    public function getTechnicalStatus(): string
    {
        return TechnicalStatus::getLabelFrom((string) $this->getTechnicalStatusNumber());
    }

    public function getTechnicalStatusNumber(): int
    {
        $technicalStatus = 0;
        $amountSubsystem = 0;
        $subSystems = ($this->isOriginal()) ? $this->getOriginalSubsystems() : $this->getReplySubsystems();

        /** @var SubSystem $subSystem */
        foreach ($subSystems as $subSystem) {
            ++$amountSubsystem;
            $value = $subSystem->getTechnicalStatusNumber();
            $technicalStatus += (int) TechnicalStatus::tryFrom((string) $value)?->value;
        }

        return (int) floor($technicalStatus / $amountSubsystem);
    }
}
